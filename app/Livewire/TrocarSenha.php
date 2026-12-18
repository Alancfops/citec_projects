<?php

namespace App\Livewire;

use App\Models\Usuario;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

// Primeiro acesso (03/11/2026): quem entrou com a senha temporária cria a própria antes de usar o sistema
// (o middleware "conta" manda para cá). Quem já trocou, ou não usa senha (conta acadêmica), volta para o quadro.
class TrocarSenha extends Component
{
    public string $senha = '';

    public string $senha_confirmation = '';

    // Regras da senha nova, as mesmas aqui e no "esqueci a senha": [regras, mensagens].
    public static function regras(string $campo): array
    {
        return [
            [$campo => ['required', 'string', 'max:200', 'confirmed', function ($atributo, $senha, $falhar) {
                if ($faltas = Usuario::faltasNaSenha((string) $senha)) {
                    $ultima = array_pop($faltas);
                    $falhar('A senha precisa ter pelo menos '.($faltas ? implode(', ', $faltas).' e ' : '').$ultima.'.');
                }
            }]],
            [
                "{$campo}.required" => 'Crie uma senha.',
                "{$campo}.max" => 'Essa senha é longa demais.',
                "{$campo}.confirmed" => 'As duas senhas não estão iguais. Digite de novo.',
            ],
        ];
    }

    public function mount(): void
    {
        if (! Auth::user()->precisaTrocarSenha()) {
            $this->redirectRoute('raiz');
        }
    }

    public function salvar(): void
    {
        try {
            $this->validate(...self::regras('senha'));
        } catch (ValidationException $erro) {
            $this->dispatch('login-erro');

            throw $erro;
        }

        // Desativada enquanto estava nesta tela: sai sem gravar (a rota não passa pelo middleware "conta").
        $usuario = Auth::user()->fresh();
        if (! $usuario?->ativo) {
            Auth::guard('web')->logout();
            session()->invalidate();
            session()->regenerateToken();
            $this->redirectRoute('login');

            return;
        }

        if ($usuario->ehSenhaAtual($this->senha)) {
            $this->addError('senha', Usuario::MENSAGEM_SENHA_IGUAL);
            $this->dispatch('login-erro');

            return;
        }

        $usuario->definirSenha($this->senha);
        $this->continuarNaSessao($usuario);
        $this->redirectRoute('raiz');
    }

    // As outras sessões da conta caem com a senha nova (AuthenticateSession, bootstrap/app.php); esta continua:
    // o login é refeito, guardando a marca da senha nova. Quem entrou com "lembrar de mim" (o navegador traz o
    // cookie) ganha o cookie de novo, com a marca da senha nova (o antigo deixa de valer).
    private function continuarNaSessao(Usuario $usuario): void
    {
        $lembrar = request()->cookies->has(Auth::guard()->getRecallerName());
        Auth::login($usuario, $lembrar);
    }

    public function render(): View
    {
        return view('livewire.trocar-senha', ['usuario' => Auth::user()])->title('Crie a sua senha · Projetos CITEC');
    }
}
