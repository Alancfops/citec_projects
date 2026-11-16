<?php

namespace App\Livewire;

use App\Models\Etapa;
use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Etapas de um projeto na janela do quadro: uma lista de estado por etapa. Trocar o estado recalcula
// o status do projeto e avisa a tela ('etapas-alteradas'); concluir conclui as anteriores e em andamento
// reabre as seguintes concluídas.
class EtapasProjeto extends Component
{
    #[Locked]
    public Projeto $projeto;

    public function mudarEstado(int $etapaId, string $estado): void
    {
        $this->authorize('mudar_etapas');
        $etapa = $this->projeto->etapas()->whereKey($etapaId)->first(); // etapa de outro projeto: 404
        abort_unless($etapa, 404);
        $this->authorize('mudar-etapa', $etapa->nome);

        if (! in_array($estado, Etapa::ESTADOS, true)) {
            $this->addError("estado.{$etapaId}", 'não é válido');

            return;
        }

        $etapa->mudarPara($estado);
        $this->dispatch('etapas-alteradas');
    }

    public function render(): View
    {
        $etapas = $this->projeto->etapas()->get();

        return view('livewire.etapas-projeto', [
            'etapas' => $etapas,
            'concluidas' => $etapas->filter->concluida()->count(),
        ]);
    }
}
