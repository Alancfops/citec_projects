<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfereAcessoAoProjeto;
use App\Models\Etapa;
use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

// Etapas de um projeto na janela do quadro: uma lista de estado por etapa. Trocar o estado recalcula
// o status do projeto e avisa a tela ('etapas-alteradas'). Em andamento, em revisão ou concluída conclui as
// anteriores; em andamento ou em revisão reabre as seguintes concluídas (Etapa::mudarPara). A conta precisa
// poder mudar todas as etapas que a troca alteraria; senão nada muda e a etapa mostra o motivo. Quem só pode
// iniciar uma etapa (a design no Desenvolvimento) escolhe só entre Pendente e Em andamento enquanto ela está pendente.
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
        $permitidos = auth()->user()->estadosPermitidosPara($etapa);
        abort_if($permitidos === [], 403);

        if (! in_array($estado, Etapa::ESTADOS, true)) {
            $this->addError("estado.{$etapaId}", 'não é válido');

            return;
        }
        if (! in_array($estado, $permitidos, true)) { // só pode iniciá-la (ex.: a design no Desenvolvimento)
            $this->addError("estado.{$etapaId}", "Você só pode iniciar a etapa {$etapa->rotuloNome()} (de Pendente para Em andamento).");

            return;
        }

        $bloqueadas = auth()->user()->etapasQueNaoPodeMudar($etapa->mudancasAoMudar($estado));
        if ($bloqueadas !== []) {
            $this->addError("estado.{$etapaId}", Etapa::semPermissaoPara($bloqueadas).', que essa mudança também alteraria.');

            return;
        }

        $etapa->mudarPara($estado);
        $this->dispatch('etapas-alteradas');
    }

    // A cliente validou o protótipo (ConfirmacoesCliente): as etapas podem ter mudado por fora desta lista.
    #[On('etapas-alteradas-pela-cliente')]
    public function recarregar(): void {}

    public function render(): View
    {
        $etapas = $this->projeto->etapas()->get();

        return view('livewire.etapas-projeto', [
            'etapas' => $etapas,
            // [id da etapa => estados que a conta pode escolher]; sem a etapa, só se vê o estado.
            'estadosPermitidos' => $etapas->mapWithKeys(fn (Etapa $etapa) => [$etapa->id => auth()->user()->estadosPermitidosPara($etapa)])->filter()->all(),
            'concluidas' => $etapas->filter->concluida()->count(),
        ]);
    }
}
