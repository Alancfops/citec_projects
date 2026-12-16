<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfereAcessoAoProjeto;
use App\Models\Projeto;
use App\Models\Recado;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

// Observações do projeto (janela do projeto, embaixo das Etapas): recados com equipe, autor e data, o mais
// novo no topo. Mostra os 3 últimos e "Ver todas". Recado não é editado; quem pode remover vê "Remover".
class ObservacaoProjeto extends Component
{
    use ConfereAcessoAoProjeto;

    public const VISIVEIS = 3;

    #[Locked]
    public Projeto $projeto;

    public bool $escrevendo = false;

    public bool $todas = false;

    public ?string $texto = '';

    public function escrever(): void
    {
        $this->authorize('observacoes');
        $this->escrevendo = true;
    }

    // Recado escrito por outra parte da janela (ex.: confirmação do cliente): a lista aparece no próximo render.
    #[On('recados-alterados')]
    public function aoAlterarRecados(): void {}

    public function cancelar(): void
    {
        $this->reset('escrevendo', 'texto');
        $this->resetValidation();
    }

    public function salvar(): void
    {
        $this->authorize('observacoes');
        $this->texto = trim((string) $this->texto);
        $this->validate(['texto' => Recado::regras()], Recado::mensagens('texto'));

        $this->projeto->adicionarRecado($this->texto, auth()->user());
        $this->reset('escrevendo', 'texto');
        $this->dispatch('observacao-salva');
    }

    // Só recado deste projeto e que a conta atual pode remover; o resto é ignorado.
    public function remover(int $id): void
    {
        $recado = $this->projeto->recados()->whereKey($id)->first();
        if ($recado && $this->podeRemover($recado)) {
            $recado->delete();
        }
    }

    // Quem escreveu remove o seu; a CITEC remove qualquer um.
    public function podeRemover(Recado $recado): bool
    {
        return (bool) auth()->user() && $recado->podeSerRemovidoPor(auth()->user());
    }

    public function verTodas(): void
    {
        $this->todas = true;
    }

    public function render(): View
    {
        $total = $this->projeto->recados()->count();

        return view('livewire.observacao-projeto', [
            'recados' => $this->projeto->recados()->when(! $this->todas, fn ($consulta) => $consulta->limit(self::VISIVEIS))->get(),
            'total' => $total,
        ]);
    }
}
