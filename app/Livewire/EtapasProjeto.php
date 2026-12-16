<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfereAcessoAoProjeto;
use App\Models\Etapa;
use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Etapas de um projeto na janela do quadro: uma lista de estado por etapa. Trocar o estado recalcula
// o status do projeto e avisa a tela ('etapas-alteradas'). Em andamento, em revisão ou concluída conclui as
// anteriores; em andamento ou em revisão reabre as seguintes concluídas (Etapa::mudarPara). A conta precisa
// poder mudar todas as etapas que a troca alteraria; senão nada muda e a etapa mostra o motivo.
class EtapasProjeto extends Component
{
    use ConfereAcessoAoProjeto;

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

        $bloqueadas = array_filter($etapa->etapasAlteradasAoMudar($estado), fn (string $nome) => Gate::denies('mudar-etapa', $nome));
        if ($bloqueadas !== []) {
            $this->addError("estado.{$etapaId}", Etapa::semPermissaoPara($bloqueadas).', que essa mudança também alteraria.');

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
