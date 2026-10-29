<?php

namespace App\Livewire;

use App\Models\Projeto;
use App\Models\Recado;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Observações do projeto (janela do projeto, embaixo das Etapas): recados com equipe, autor e data, o mais
// novo no topo. Mostra os 3 últimos e "Ver todas". Recado não é editado nem apagado.
class ObservacaoProjeto extends Component
{
    public const VISIVEIS = 3;

    #[Locked]
    public Projeto $projeto;

    public bool $escrevendo = false;

    public bool $todas = false;

    public ?string $texto = '';

    public function escrever(): void
    {
        $this->escrevendo = true;
    }

    public function cancelar(): void
    {
        $this->reset('escrevendo', 'texto');
        $this->resetValidation();
    }

    public function salvar(): void
    {
        $this->texto = trim((string) $this->texto);
        $this->validate(['texto' => Recado::regras()], Recado::mensagens('texto'));

        $this->projeto->adicionarRecado($this->texto);
        $this->reset('escrevendo', 'texto');
        $this->dispatch('observacao-salva');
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
