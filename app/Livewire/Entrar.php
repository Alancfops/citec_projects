<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

// Tela de login (prévia de 26/10/2026, para o usuário testar o visual e o Cesmaquinho): ainda não há
// usuários nem bloqueio das páginas. Quem dá o acesso é o admin da equipe CITEC (sem "Criar conta").
// TEMPORÁRIO: um único acesso fixo de teste; sai quando vier o gerenciamento de usuários.
class Entrar extends Component
{
    private const USUARIO_TEMPORARIO = 'citec';

    private const SENHA_TEMPORARIA = '12345';

    public string $usuario = '';

    public string $senha = '';

    // Errou: o "login-erro" faz o Cesmaquinho pôr as mãos na cintura e o cartão tremer.
    public function entrar(): void
    {
        try {
            $this->validate(
                ['usuario' => 'required', 'senha' => 'required'],
                ['usuario.required' => 'Informe o usuário.', 'senha.required' => 'Informe a senha.'],
            );
        } catch (ValidationException $erro) {
            $this->dispatch('login-erro');

            throw $erro;
        }

        $certo = hash_equals(self::USUARIO_TEMPORARIO, mb_strtolower(trim($this->usuario)))
            && hash_equals(self::SENHA_TEMPORARIA, $this->senha);
        if (! $certo) {
            $this->addError('senha', 'Usuário ou senha incorretos.');
            $this->dispatch('login-erro');

            return;
        }

        $this->redirectRoute('raiz');
    }

    public function render(): View
    {
        return view('livewire.entrar')->title('Entrar · Projetos CITEC');
    }
}
