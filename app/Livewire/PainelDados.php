<?php

namespace App\Livewire;

use App\Models\Quadro;
use App\Support\NumerosDoPainel;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

// Painel de dados: os números do sistema em gráficos para o chefe, a coordenação e
// parceiros. Só leitura; a permissão (ver_painel_dados, por ora só CITEC) é conferida na rota.
class PainelDados extends Component
{
    // Id do quadro do semestre filtrado; null (ou um id que não existe) = todos os semestres.
    #[Url]
    public ?string $semestre = null;

    public function render(): View
    {
        $quadros = Quadro::orderBy('semestre')
            ->withCount(['projetos', 'projetos as concluidos_count' => fn ($projetos) => $projetos->where('projetos.status', 'concluido')])
            ->get();
        $filtrado = ctype_digit((string) $this->semestre) ? $quadros->firstWhere('id', (int) $this->semestre) : null;

        return view('livewire.painel-dados', [
            'numeros' => (new NumerosDoPainel($filtrado, $quadros))->todos(),
            'semestres' => $quadros->reverse()->map(fn (Quadro $quadro) => [
                'id' => $quadro->id, 'semestre' => $quadro->semestre, 'vigente' => $quadro->ehVigente(),
            ])->values()->all(),
            'semestreFiltrado' => $filtrado?->semestre,
        ])->title('Painel de dados');
    }
}
