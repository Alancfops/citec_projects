<?php

namespace App\Livewire;

use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Observação do projeto editável no lugar (janela do projeto no quadro e página do projeto), sem abrir o formulário.
class ObservacaoProjeto extends Component
{
    #[Locked]
    public Projeto $projeto;

    public bool $editando = false;

    public ?string $texto = '';

    public function editar(): void
    {
        $this->texto = $this->projeto->observacao ?? '';
        $this->editando = true;
    }

    public function cancelar(): void
    {
        $this->editando = false;
        $this->resetValidation();
    }

    public function salvar(): void
    {
        $this->texto = trim((string) $this->texto);
        $this->validate(
            ['texto' => ['nullable', 'string', 'max:'.Projeto::MAXIMO_OBSERVACAO]],
            ['texto.max' => 'é muito longa (máximo de '.Projeto::MAXIMO_OBSERVACAO.' caracteres)'],
        );

        $this->projeto->observacao = $this->texto;
        $this->projeto->save();
        $this->editando = false;
        $this->dispatch('observacao-salva');
    }

    public function render(): View
    {
        return view('livewire.observacao-projeto');
    }
}
