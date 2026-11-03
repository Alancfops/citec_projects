<?php

namespace App\Livewire;

use App\Models\Projeto;
use App\Models\Recado;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Observações do projeto (janela do projeto, embaixo das Etapas): recados com equipe, autor e data, o mais
// novo no topo. Mostra os 3 últimos e "Ver todas". Recado não é editado; quem pode remover vê "Remover".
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

    // Só recado deste projeto e que a conta atual pode remover; o resto é ignorado.
    public function remover(int $id): void
    {
        $recado = $this->projeto->recados()->whereKey($id)->first();
        if ($recado && $this->podeRemover($recado)) {
            $recado->delete();
        }
    }

    // O recado ainda não guarda a conta de quem escreveu (vem fixo "Equipe CITEC"), então por enquanto só
    // quem tem o perfil CITEC remove. Quando o recado ganhar o autor, quem escreveu remove o seu também.
    public function podeRemover(Recado $recado): bool
    {
        return (bool) auth()->user()?->ehCitec() && $recado->podeSerRemovidoPor(Recado::EQUIPE_PADRAO, Recado::AUTOR_PADRAO);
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
