<?php

namespace App\Models;

use App\Mail\CodigoRecuperacao;
use App\Mail\SenhaTemporaria;
use App\Support\PreviaAcessos;
use Illuminate\Foundation\Auth\User as Autenticavel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Conta de acesso (03/11/2026). Só a CITEC cadastra. Desde 10/11/2026 só as contas da CITEC (que não existem
// no SSO) entram com email acadêmico e senha: a senha temporária vai por email e vence; no primeiro acesso a
// pessoa cria a própria (trocar_senha); quem esquece recebe um código de 6 números por email, que vale pouco
// tempo e poucas tentativas. As outras contas entram só pelo SSO da CESMAC (usuário CESMAC ou matrícula),
// não têm senha e o email delas é só contato (opcional).
// Os perfis ainda são os da prévia (App\Support\PreviaAcessos); por enquanto só "gerenciar usuários"
// é conferido, o resto das permissões vem depois.
class Usuario extends Autenticavel
{
    public const DOMINIO = 'cesmac.edu.br';

    public const DIAS_SENHA_TEMPORARIA = 7;

    public const MINUTOS_CODIGO = 15;

    public const TENTATIVAS_CODIGO = 5;

    public const TAMANHO_MINIMO_SENHA = 8;

    // Senha das contas dos dados de exemplo (desenvolvimento e testes; nunca roda em produção).
    public const SENHA_EXEMPLO = 'citec12345';

    protected $table = 'usuarios';

    protected $fillable = ['nome', 'email', 'perfil', 'permissoes', 'ativo', 'usuario_cesmac', 'matricula'];

    protected $hidden = ['password', 'remember_token', 'codigo_hash'];

    // Os mesmos padrões do banco, para a conta recém-criada já tê-los sem recarregar.
    protected $attributes = ['ativo' => true, 'trocar_senha' => true, 'codigo_tentativas' => 0];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permissoes' => 'array',
            'ativo' => 'boolean',
            'trocar_senha' => 'boolean',
            'senha_temporaria_expira_em' => 'datetime',
            'codigo_expira_em' => 'datetime',
            'ultimo_acesso_em' => 'datetime',
        ];
    }

    public static function normalizarEmail(?string $email): string
    {
        return Str::lower(trim((string) $email));
    }

    public static function emailAcademico(?string $email): bool
    {
        return str_ends_with(self::normalizarEmail($email), '@'.self::DOMINIO);
    }

    public static function porEmail(?string $email): ?self
    {
        return self::whereRaw('lower(email) = ?', [self::normalizarEmail($email)])->first();
    }

    // Email vazio vira nulo (o índice único aceita vários nulos).
    public function setEmailAttribute(?string $email): void
    {
        $this->attributes['email'] = self::normalizarEmail($email) ?: null;
    }

    // --- Senha: só a CITEC ---

    public function usaSenha(): bool
    {
        return $this->ehCitec();
    }

    // Conta que pode entrar com email e senha (ou pedir o código de "esqueci a senha").
    public static function contaComSenhaPorEmail(?string $email): ?self
    {
        $usuario = self::porEmail($email);

        return $usuario?->usaSenha() ? $usuario : null;
    }

    public function precisaTrocarSenha(): bool
    {
        return $this->usaSenha() && $this->trocar_senha;
    }

    // --- Login com a conta CESMAC (SSO) ---

    // Usuário CESMAC e matrícula: minúsculas e sem espaços nas pontas; vazio vira nulo (a coluna é única).
    public static function normalizarLoginCesmac(?string $login): ?string
    {
        $login = Str::lower(trim((string) $login));

        return $login === '' ? null : $login;
    }

    // O SSO manda um texto só (usuário ou matrícula). Se ele casar com duas contas, não escolhe nenhuma.
    public static function porLoginCesmac(?string $login): ?self
    {
        $login = self::normalizarLoginCesmac($login);
        if ($login === null) {
            return null;
        }
        $encontrados = self::where('usuario_cesmac', $login)->orWhere('matricula', $login)->limit(2)->get();

        return $encontrados->count() === 1 ? $encontrados->first() : null;
    }

    public function setUsuarioCesmacAttribute(?string $login): void
    {
        $this->attributes['usuario_cesmac'] = self::normalizarLoginCesmac($login);
    }

    public function setMatriculaAttribute(?string $login): void
    {
        $this->attributes['matricula'] = self::normalizarLoginCesmac($login);
    }

    // A conta da CITEC nasce com a senha temporária enviada por email; as outras, sem senha (entram pelo SSO).
    public static function criar(array $dados): self
    {
        if (($dados['perfil'] ?? null) === 'citec') {
            return self::criarComSenhaTemporaria($dados);
        }

        $usuario = new self($dados);
        $usuario->forceFill(['password' => null, 'trocar_senha' => false])->save();

        return $usuario;
    }

    // Cria a conta e manda a senha temporária para o email. Se o email não sai, a conta não fica gravada
    // (senão ela existiria sem ninguém saber a senha): a exceção sobe para quem chamou.
    public static function criarComSenhaTemporaria(array $dados): self
    {
        return DB::transaction(function () use ($dados) {
            $usuario = new self($dados);
            $senha = $usuario->prepararSenhaTemporaria();
            $usuario->save();
            Mail::to($usuario->email)->send(new SenhaTemporaria($usuario, $senha));

            return $usuario;
        });
    }

    // Grava a edição. Quem passa para a CITEC ganha senha temporária por email (se o email não sai, nada é
    // gravado e a exceção sobe); quem sai da CITEC perde a senha. Devolve se mandou a senha temporária.
    public function atualizar(array $dados): bool
    {
        $eraCitec = $this->ehCitec();
        $this->fill($dados);
        $entraNaCitec = ! $eraCitec && $this->ehCitec();
        if ($eraCitec && ! $this->ehCitec()) {
            $this->removerSenha();
        }

        return DB::transaction(function () use ($entraNaCitec) {
            $senha = $entraNaCitec ? $this->prepararSenhaTemporaria() : null;
            $this->save();
            if ($senha !== null) {
                Mail::to($this->email)->send(new SenhaTemporaria($this, $senha));
            }

            return $entraNaCitec;
        });
    }

    public function senhaTemporariaVencida(): bool
    {
        return $this->trocar_senha && $this->senha_temporaria_expira_em?->isPast();
    }

    public function definirSenha(string $senha): void
    {
        $this->forceFill([
            'password' => $senha,
            'trocar_senha' => false,
            'senha_temporaria_expira_em' => null,
            'codigo_hash' => null,
            'codigo_expira_em' => null,
            'codigo_tentativas' => 0,
        ])->save();
    }

    // Um código novo substitui o anterior.
    public function enviarCodigoRecuperacao(): void
    {
        $codigo = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
        $this->forceFill([
            'codigo_hash' => Hash::make($codigo),
            'codigo_expira_em' => Carbon::now()->addMinutes(self::MINUTOS_CODIGO),
            'codigo_tentativas' => 0,
        ])->save();
        Mail::to($this->email)->send(new CodigoRecuperacao($this, $codigo));
    }

    // Errar conta uma tentativa; passou do limite ou do prazo, nem o código certo vale (pede outro).
    public function conferirCodigo(string $codigo): bool
    {
        if ($this->codigo_hash === null || $this->codigo_expira_em?->isPast() || $this->codigo_tentativas >= self::TENTATIVAS_CODIGO) {
            return false;
        }
        if (Hash::check(preg_replace('/\D/', '', $codigo), $this->codigo_hash)) {
            return true;
        }
        $this->increment('codigo_tentativas');

        return false;
    }

    // Confere o código de novo na hora de gravar a senha, e o código deixa de valer.
    public function redefinirSenhaComCodigo(string $codigo, string $senha): bool
    {
        if (! $this->conferirCodigo($codigo)) {
            return false;
        }
        $this->definirSenha($senha);

        return true;
    }

    public function registrarAcesso(): void
    {
        $this->forceFill(['ultimo_acesso_em' => Carbon::now()])->save();
    }

    public function permissoesEfetivas(): array
    {
        if ($this->perfil === PreviaAcessos::PERSONALIZADO) {
            return $this->getAttribute('permissoes') ?? [];
        }

        return collect(PreviaAcessos::perfis())->firstWhere('id', $this->perfil)['permissoes'] ?? [];
    }

    public function podeGerenciarUsuarios(): bool
    {
        return in_array('usuarios', $this->permissoesEfetivas(), true);
    }

    public function ehCitec(): bool
    {
        return $this->perfil === 'citec';
    }

    public function nomeDoPerfil(): string
    {
        if ($this->perfil === PreviaAcessos::PERSONALIZADO) {
            return 'Personalizado';
        }

        return collect(PreviaAcessos::perfis())->firstWhere('id', $this->perfil)['nome'] ?? $this->perfil;
    }

    // Põe uma senha temporária nova (sem gravar) e devolve o texto dela, para ir por email.
    private function prepararSenhaTemporaria(): string
    {
        $senha = self::gerarSenhaTemporaria();
        $this->forceFill([
            'password' => $senha,
            'trocar_senha' => true,
            'senha_temporaria_expira_em' => Carbon::now()->addDays(self::DIAS_SENHA_TEMPORARIA),
        ]);

        return $senha;
    }

    private function removerSenha(): void
    {
        $this->forceFill([
            'password' => null,
            'trocar_senha' => false,
            'senha_temporaria_expira_em' => null,
            'codigo_hash' => null,
            'codigo_expira_em' => null,
            'codigo_tentativas' => 0,
            'remember_token' => null,
        ]);
    }

    // Sem letras que se confundem (l, 1, O, 0), para a pessoa digitar sem erro.
    private static function gerarSenhaTemporaria(): string
    {
        $letras = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';

        return implode('', array_map(fn () => $letras[random_int(0, strlen($letras) - 1)], range(1, 10)));
    }
}
