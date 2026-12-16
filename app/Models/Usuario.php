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

// Conta de acesso (03/11/2026). Só a CITEC cadastra. Desde 13/11/2026 há dois tipos:
// - Acadêmica (tem login_cesmac, o usuário CESMAC ou a matrícula): entra pelo SSO da CESMAC, não tem senha e
//   o email é só contato (opcional).
// - Externa (sem login_cesmac: parcerias e a própria CITEC, que não existe no SSO): entra com email (de
//   qualquer domínio) e senha. A senha temporária vai por email e vence; no primeiro acesso a pessoa cria a
//   própria (trocar_senha); quem esquece recebe um código de 6 números por email, que vale pouco tempo e
//   poucas tentativas.
// Os perfis ainda são os da prévia (App\Support\PreviaAcessos). Desde 16/11/2026 as permissões valem de
// verdade (pode()): o que a conta não pode fazer some da tela e é recusado no servidor.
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

    protected $fillable = ['nome', 'email', 'perfil', 'permissoes', 'ativo', 'login_cesmac'];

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

    // --- Senha: só as contas externas ---

    public function usaSenha(): bool
    {
        return $this->login_cesmac === null;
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

    // Usuário CESMAC ou matrícula: minúsculas e sem espaços nas pontas; vazio vira nulo (a coluna é única).
    // O e-mail institucional vale como o usuário: "alan.farias@cesmac.edu.br" vira "alan.farias". E-mail de
    // outro domínio fica como está (com o @, que o formato recusa).
    public static function normalizarLoginCesmac(?string $login): ?string
    {
        $login = Str::lower(trim((string) $login));
        if (str_ends_with($login, '@'.self::DOMINIO)) {
            $login = Str::beforeLast($login, '@');
        }

        return $login === '' ? null : $login;
    }

    // Formato do login CESMAC (usuário ou matrícula, já normalizado): o da conta e o do "Acesso CESMAC" do projeto.
    public const FORMATO_LOGIN_CESMAC = '/^[a-z0-9._-]{1,60}$/';

    public static function loginCesmacValido(string $login): bool
    {
        return (bool) preg_match(self::FORMATO_LOGIN_CESMAC, $login);
    }

    // O SSO manda um texto só (usuário ou matrícula), que é o login_cesmac da conta.
    public static function porLoginCesmac(?string $login): ?self
    {
        $login = self::normalizarLoginCesmac($login);

        return $login === null ? null : self::where('login_cesmac', $login)->first();
    }

    // A primeira conta achada, na ordem dos logins dados (o "sub" do SSO antes do email).
    public static function porAlgumLoginCesmac(array $logins): ?self
    {
        foreach ($logins as $login) {
            if ($usuario = self::porLoginCesmac($login)) {
                return $usuario;
            }
        }

        return null;
    }

    public function setLoginCesmacAttribute(?string $login): void
    {
        $this->attributes['login_cesmac'] = self::normalizarLoginCesmac($login);
    }

    // A conta externa nasce com a senha temporária enviada por email; a acadêmica, sem senha (entra pelo SSO).
    public static function criar(array $dados): self
    {
        $usuario = new self($dados);
        if ($usuario->usaSenha()) {
            return self::criarComSenhaTemporaria($dados);
        }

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

    // Grava a edição. A conta que passa a ser externa ganha senha temporária por email (se o email não sai,
    // nada é gravado e a exceção sobe); a que passa a ser acadêmica perde a senha. Devolve se mandou a senha.
    public function atualizar(array $dados): bool
    {
        $usavaSenha = $this->usaSenha();
        $this->fill($dados);
        $passaAUsarSenha = ! $usavaSenha && $this->usaSenha();
        if ($usavaSenha && ! $this->usaSenha()) {
            $this->removerSenha();
        }

        return DB::transaction(function () use ($passaAUsarSenha) {
            $senha = $passaAUsarSenha ? $this->prepararSenhaTemporaria() : null;
            $this->save();
            if ($senha !== null) {
                Mail::to($this->email)->send(new SenhaTemporaria($this, $senha));
            }

            return $passaAUsarSenha;
        });
    }

    public function senhaTemporariaVencida(): bool
    {
        return $this->trocar_senha && $this->senha_temporaria_expira_em?->isPast();
    }

    // Formato da senha (16/11/2026): pelo menos 8 caracteres, 4 letras (com 1 maiúscula e 1 minúscula) e 4 números.
    public const LETRAS_SENHA = 4;

    public const NUMEROS_SENHA = 4;

    // O que falta na senha, na ordem em que aparece na tela ([] = está no formato). Letra com acento conta.
    public static function faltasNaSenha(string $senha): array
    {
        $conta = fn (string $padrao) => preg_match_all($padrao, $senha);

        return array_keys(array_filter([
            self::TAMANHO_MINIMO_SENHA.' caracteres' => mb_strlen($senha) < self::TAMANHO_MINIMO_SENHA,
            self::LETRAS_SENHA.' letras' => $conta('/\p{L}/u') < self::LETRAS_SENHA,
            '1 letra maiúscula' => $conta('/\p{Lu}/u') < 1,
            '1 letra minúscula' => $conta('/\p{Ll}/u') < 1,
            self::NUMEROS_SENHA.' números' => $conta('/\d/') < self::NUMEROS_SENHA,
        ]));
    }

    public const MENSAGEM_SENHA_IGUAL = 'A senha nova precisa ser diferente da atual.';

    // A senha nova não pode repetir a atual (nem a temporária que chegou por email no primeiro acesso).
    public function ehSenhaAtual(string $senha): bool
    {
        return $this->password !== null && Hash::check($senha, $this->password);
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
            return $this->permissoesDoCatalogo();
        }

        return collect(PreviaAcessos::perfis())->firstWhere('id', $this->perfil)['permissoes'] ?? [];
    }

    // As chaves gravadas no Personalizado que ainda estão no catálogo: as de áreas que saíram do sistema
    // (o registro de software, 12/2026) ficam no banco, mas não valem nem aparecem.
    public function permissoesDoCatalogo(): array
    {
        return array_values(array_intersect($this->getAttribute('permissoes') ?? [], array_keys(PreviaAcessos::PERMISSOES)));
    }

    // Uma permissão do catálogo (App\Support\PreviaAcessos::PERMISSOES), pelo perfil ou pelo Personalizado.
    // Cada uma vira um Gate com o mesmo nome (AppServiceProvider), para @can e $this->authorize().
    public function pode(string $permissao): bool
    {
        return in_array($permissao, $this->permissoesEfetivas(), true);
    }

    // Etapa do desenvolvimento (Etapa::NOMES) que a conta pode mudar: "Mudar etapas" e a etapa marcada.
    public function podeMudarEtapa(string $etapa): bool
    {
        return $this->pode('mudar_etapas') && $this->pode("etapa_{$etapa}");
    }

    // Uma troca de estado de uma etapa: com a etapa marcada, qualquer uma; sem ela, só iniciar (de Pendente para
    // Em andamento) a etapa que tem permissão de iniciar (PreviaAcessos::INICIAR_ETAPA: o Desenvolvimento, da design).
    public function podeMudarEtapaDe(string $etapa, string $de, string $para): bool
    {
        if ($this->podeMudarEtapa($etapa)) {
            return true;
        }
        $iniciar = PreviaAcessos::INICIAR_ETAPA[$etapa] ?? null;

        return $iniciar !== null && $de === 'pendente' && $para === 'em_andamento' && $this->pode('mudar_etapas') && $this->pode($iniciar);
    }

    // $mudancas: [etapa => [estado de antes, estado novo]] (Etapa::mudancasAoCriarEm, Etapa::mudancasAoMudar,
    // Projeto::mudancasAoMover). Devolve as etapas que a conta não pode mudar assim, na ordem dada.
    public function etapasQueNaoPodeMudar(array $mudancas): array
    {
        return array_keys(array_filter($mudancas, fn (array $mudanca, string $etapa) => ! $this->podeMudarEtapaDe($etapa, ...$mudanca), ARRAY_FILTER_USE_BOTH));
    }

    // Os estados que a conta pode escolher para a etapa agora (o atual incluso); [] = nenhuma troca possível.
    public function estadosPermitidosPara(Etapa $etapa): array
    {
        $estados = array_values(array_filter(Etapa::ESTADOS,
            fn (string $estado) => $estado !== $etapa->estado && $this->podeMudarEtapaDe($etapa->nome, $etapa->estado, $estado)));

        return $estados === [] ? [] : array_values(array_intersect(Etapa::ESTADOS, [$etapa->estado, ...$estados]));
    }

    // Só o perfil CITEC (16/12/2026): a chave "usuarios" que um Personalizado tenha gravada não vale.
    public function podeGerenciarUsuarios(): bool
    {
        return $this->ehCitec();
    }

    // Desenvolvedor e Cliente: o perfil é ligado a projetos e a conta só enxerga os que têm o login dela
    // (Projeto::visiveisPara).
    public function veSoProjetosLigados(): bool
    {
        return in_array($this->perfil, PreviaAcessos::PERFIS_LIGADOS_A_PROJETOS, true);
    }

    // A professora cliente: confirma no projeto dela (protótipo validado, liberado para apresentação).
    public function ehCliente(): bool
    {
        return $this->perfil === 'cliente';
    }

    public function ehCitec(): bool
    {
        return $this->perfil === 'citec';
    }

    // Etiqueta da equipe nos recados: o perfil; a conta externa com Personalizado (o visitante, alguém de
    // fora que a CITEC liberou para acompanhar) aparece como "Visitante".
    public function nomeDaEquipe(): string
    {
        return $this->usaSenha() && $this->perfil === PreviaAcessos::PERSONALIZADO ? 'Visitante' : $this->nomeDoPerfil();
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
    // 10 caracteres no formato da senha: 3 maiúsculas, 3 minúsculas e 4 números, embaralhados (sem os que se
    // confundem, como l, I, O, 0 e 1).
    private static function gerarSenhaTemporaria(): string
    {
        $sortear = fn (string $de, int $quantos) => array_map(fn () => $de[random_int(0, strlen($de) - 1)], range(1, $quantos));
        $caracteres = [...$sortear('ABCDEFGHJKMNPQRSTUVWXYZ', 3), ...$sortear('abcdefghjkmnpqrstuvwxyz', 3), ...$sortear('23456789', 4)];
        for ($i = count($caracteres) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$caracteres[$i], $caracteres[$j]] = [$caracteres[$j], $caracteres[$i]];
        }

        return implode('', $caracteres);
    }
}
