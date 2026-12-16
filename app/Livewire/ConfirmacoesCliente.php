<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfereAcessoAoProjeto;
use App\Models\ConfirmacaoCliente;
use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

// "Confirmações do cliente" na janela do projeto (coluna da direita): a cliente do projeto confirma que
// validou o protótipo e que libera o projeto para apresentação (com "tem certeza?", é definitivo para ela);
// a CITEC pode desfazer; os outros veem o selo ou "Aguardando o cliente". Cada mudança deixa um recado. Validar
// o protótipo pode passar o projeto para Desenvolvimento: avisa o quadro/painel e a lista de etapas.
class ConfirmacoesCliente extends Component
{
    use ConfereAcessoAoProjeto;

    #[Locked]
    public Projeto $projeto;

    public function confirmar(string $tipo): void
    {
        abort_unless($this->podeConfirmar() && isset(ConfirmacaoCliente::TIPOS[$tipo]), 403);

        $confirmacao = $this->projeto->confirmarPeloCliente($tipo, auth()->user());
        $this->dispatch('recados-alterados');
        if ($tipo === 'prototipo' && $confirmacao->wasRecentlyCreated) { // pode ter passado para Desenvolvimento
            $this->dispatch('etapas-alteradas');
            $this->dispatch('etapas-alteradas-pela-cliente')->to(EtapasProjeto::class);
        }
    }

    public function desfazer(string $tipo): void
    {
        abort_unless(auth()->user()->ehCitec() && isset(ConfirmacaoCliente::TIPOS[$tipo]), 403);

        $this->projeto->desfazerConfirmacao($tipo, auth()->user());
        $this->dispatch('recados-alterados');
    }

    // Só a conta Cliente ligada a este projeto (pela matrícula ou usuário CESMAC).
    public function podeConfirmar(): bool
    {
        $usuario = auth()->user();

        return $usuario->ehCliente() && $this->projeto->visivelPara($usuario);
    }

    public function render(): View
    {
        return view('livewire.confirmacoes-cliente', [
            'confirmacoes' => $this->projeto->confirmacoesCliente()->get()->keyBy('tipo'),
            'podeConfirmar' => $this->podeConfirmar(),
            'podeDesfazer' => auth()->user()->ehCitec(),
        ]);
    }
}
