<?php

namespace App\Livewire;

use App\Http\Controllers\EntrarComoController;
use App\Models\Usuario;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

// Tela de login (03/11/2026). Desde 13/11/2026 há duas entradas: o login acadêmico (SSO da CESMAC,
// LoginCesmacController) para as contas acadêmicas, e email e senha para as externas (parcerias e a CITEC,
// que não existe no SSO). Para as contas acadêmicas, senha e "esqueci a senha" respondem como se a conta não
// existisse. Não há "Criar conta" (quem cadastra é a CITEC).
// "Esqueceu a senha?" troca o conteúdo do cartão: email → código de 6 números → senha nova (e já entra).
// As mensagens são para quem não é da área de tecnologia: dizem o que aconteceu e o que fazer.
class Entrar extends Component
{
    // Falhas de login: por email + IP (5 por minuto), por email sozinho (quem troca de IP para testar senhas
    // numa conta) e por IP sozinho (quem testa uma senha em muitas contas). [máximo, segundos].
    private const LIMITES_LOGIN = ['email_ip' => [5, 60], 'email' => [10, 900], 'ip' => [30, 900]];

    // Hash bcrypt (custo 12, como o padrão) de um texto aleatório descartado: ninguém acerta essa senha.
    private const HASH_FALSO = '$2y$12$lomtkhxxK9JhlJ7tgcmBkebch74eXDZ5csOmOl2kXtmokcw/E1OFG';

    // Pedidos de código: por email + IP (3 a cada 10 minutos) e por email sozinho (5 por hora). [máximo, segundos].
    private const LIMITES_CODIGO = ['email_ip' => [3, 600], 'email' => [5, 3600]];

    public string $email = '';

    public string $senha = '';

    // "entrar", "esqueci" (pede o email), "codigo" ou "nova-senha".
    public string $etapa = 'entrar';

    public string $codigo = '';

    public string $novaSenha = '';

    public string $novaSenha_confirmation = '';

    public string $aviso = '';

    // "Lembrar de mim": o login fica num cookie de 30 dias (config/auth.php), além da sessão. Vale também
    // para quem entra depois de criar a senha nova pelo "esqueci a senha".
    public bool $lembrar = false;

    public function mount(): void
    {
        $this->aviso = (string) session('aviso', '');
    }

    // Errou: o "login-erro" faz o Cesmaquinho pôr as mãos na cintura e o cartão tremer.
    public function entrar(): void
    {
        $this->validarOuReagir(
            ['email' => 'required', 'senha' => 'required'],
            ['email.required' => 'Informe o seu email.', 'senha.required' => 'Informe a senha.'],
        );

        $chaves = $this->chavesDeLimite('login', self::LIMITES_LOGIN);
        if ($bloqueada = $this->chaveEsgotada($chaves)) {
            $this->recusar('senha', 'Muitas tentativas erradas. Espere '.$this->esperar($bloqueada).' e tente de novo.');

            return;
        }

        // Sem conta (ou conta que não usa senha), confere contra uma senha qualquer: a resposta leva o mesmo
        // tempo e não revela quem tem acesso.
        $usuario = Usuario::contaComSenhaPorEmail($this->email);
        $senhaCerta = Hash::check($this->senha, $usuario?->password ?? self::HASH_FALSO);
        if (! $usuario || ! $senhaCerta) {
            $this->contar($chaves);
            $this->recusar('senha', 'Email ou senha incorretos.');

            return;
        }
        if (! $usuario->ativo) {
            $this->recusar('senha', 'Sua conta está desativada. Fale com a equipe CITEC.');

            return;
        }
        if ($usuario->senhaTemporariaVencida()) {
            $this->recusar('senha', 'Sua senha temporária venceu. Clique em "Esqueceu a senha?" para criar uma nova.');

            return;
        }

        // Acertou: zera os contadores do email; o do IP continua (senão uma conta válida limparia o rastro).
        RateLimiter::clear($chaves['email_ip'][0]);
        RateLimiter::clear($chaves['email'][0]);
        $this->abrirSessao($usuario);
        $usuario->precisaTrocarSenha() ? $this->redirectRoute('senha.trocar') : $this->redirectIntended(route('raiz'));
    }

    // --- Esqueci a senha ---

    public function esqueciSenha(): void
    {
        $this->resetValidation();
        $this->reset('senha', 'codigo', 'novaSenha', 'novaSenha_confirmation', 'aviso');
        $this->etapa = 'esqueci';
    }

    // A resposta é a mesma tendo conta ou não, para a tela não revelar quem tem acesso.
    public function enviarCodigo(): void
    {
        $this->validarOuReagir(
            ['email' => ['required', 'email']],
            ['email.required' => 'Informe o seu email.', 'email.email' => 'Confira o email: falta algo, como o @.'],
        );

        $chaves = $this->chavesDeLimite('codigo', self::LIMITES_CODIGO);
        if ($bloqueada = $this->chaveEsgotada($chaves)) {
            $this->recusar('email', 'Você já pediu vários códigos. Espere '.$this->esperar($bloqueada).' e peça de novo.');

            return;
        }
        $this->contar($chaves);

        // Falha no envio fica no log, mas a tela responde igual (não revela quem tem conta).
        $usuario = Usuario::contaComSenhaPorEmail($this->email);
        if ($usuario?->ativo) {
            rescue(fn () => $usuario->enviarCodigoRecuperacao());
        }

        $this->resetValidation();
        $this->codigo = '';
        $this->etapa = 'codigo';
        $this->aviso = 'Se esse email tiver acesso ao sistema, mandamos um código de 6 números para ele. Ele vale por '
            .Usuario::MINUTOS_CODIGO.' minutos. Confira também a caixa de spam.';
    }

    public function conferirCodigo(): void
    {
        $this->validarOuReagir(['codigo' => 'required'], ['codigo.required' => 'Digite o código que chegou no seu email.']);

        if (! Usuario::contaComSenhaPorEmail($this->email)?->conferirCodigo($this->codigo)) {
            $this->recusar('codigo', 'Código errado ou vencido. Confira o email ou peça um novo código.');

            return;
        }

        $this->resetValidation();
        $this->aviso = '';
        $this->etapa = 'nova-senha';
    }

    // O código é conferido de novo aqui (a etapa sozinha não vale nada) e deixa de valer. A comparação com a
    // senha atual vem só depois do código certo: antes, ela diria a quem não tem o código se acertou a senha.
    public function salvarNovaSenha(): void
    {
        $this->validarOuReagir(...TrocarSenha::regras('novaSenha'));

        $usuario = Usuario::contaComSenhaPorEmail($this->email);
        if (! $usuario?->ativo || ! $usuario->conferirCodigo($this->codigo)) {
            $this->etapa = 'codigo';
            $this->recusar('codigo', 'Código errado ou vencido. Peça um novo código.');

            return;
        }
        if ($usuario->ehSenhaAtual($this->novaSenha)) {
            $this->recusar('novaSenha', Usuario::MENSAGEM_SENHA_IGUAL); // o código continua valendo

            return;
        }
        $usuario->redefinirSenhaComCodigo($this->codigo, $this->novaSenha);

        $this->abrirSessao($usuario);
        $this->redirectRoute('raiz');
    }

    public function voltar(): void
    {
        $this->resetValidation();
        $this->reset('senha', 'codigo', 'novaSenha', 'novaSenha_confirmation', 'aviso');
        $this->etapa = 'entrar';
    }

    private function abrirSessao(Usuario $usuario): void
    {
        Auth::login($usuario, $this->lembrar);
        session()->regenerate();
        $usuario->registrarAcesso();
    }

    private function validarOuReagir(array $regras, array $mensagens = []): void
    {
        try {
            $this->validate($regras, $mensagens);
        } catch (ValidationException $erro) {
            $this->dispatch('login-erro');

            throw $erro;
        }
    }

    private function recusar(string $campo, string $mensagem): void
    {
        $this->addError($campo, $mensagem);
        $this->dispatch('login-erro');
    }

    // [tipo => [chave do RateLimiter, máximo, segundos]] para os limites dados (email_ip, email, ip). O email
    // conta igual tendo conta ou não, para o bloqueio não revelar quem tem acesso.
    private function chavesDeLimite(string $acao, array $limites): array
    {
        $email = Usuario::normalizarEmail($this->email);
        $ip = (string) request()->ip();
        $partes = ['email_ip' => "{$email}|{$ip}", 'email' => "email|{$email}", 'ip' => "ip|{$ip}"];

        return collect($limites)->map(fn (array $limite, string $tipo) => ["{$acao}|{$partes[$tipo]}", ...$limite])->all();
    }

    // A chave de um limite já esgotado, ou null.
    private function chaveEsgotada(array $chaves): ?string
    {
        foreach ($chaves as [$chave, $maximo]) {
            if (RateLimiter::tooManyAttempts($chave, $maximo)) {
                return $chave;
            }
        }

        return null;
    }

    private function contar(array $chaves): void
    {
        foreach ($chaves as [$chave, , $segundos]) {
            RateLimiter::hit($chave, $segundos);
        }
    }

    private function esperar(string $chave): string
    {
        $minutos = (int) ceil(RateLimiter::availableIn($chave) / 60);

        return $minutos <= 1 ? 'um minuto' : "{$minutos} minutos";
    }

    public function render(): View
    {
        return view('livewire.entrar', [
            'contasEntrarComo' => EntrarComoController::disponivel()
                ? Usuario::where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'perfil'])
                : collect(),
        ])->title('Entrar · Projetos CITEC');
    }
}
