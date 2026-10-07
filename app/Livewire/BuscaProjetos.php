<?php

namespace App\Livewire;

use App\Livewire\Concerns\Paginacao;
use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

// Busca em todos os semestres. Sem termo não lista nada: a página só pede a busca.
class BuscaProjetos extends Component
{
    use Paginacao;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: 1)]
    public $page = 1;

    // Alcance da busca: "semestre" volta para o quadro vigente, com o termo digitado.
    public string $escopo = 'todos';

    public function updatedEscopo(): void
    {
        if ($this->escopo === 'semestre') {
            $this->redirectRoute('raiz', array_filter(['q' => trim($this->q)]));
        }
    }

    public function updatedQ(): void
    {
        $this->page = 1;
    }

    public function updatedStatus(): void
    {
        $this->page = 1;
    }

    public function render(): View
    {
        $termo = trim($this->q);
        $parametros = array_filter(['q' => $this->q, 'status' => $this->status], fn ($valor) => $valor !== '');
        $projetos = $termo === '' ? null : $this->paginar(Projeto::buscaGeral($termo, $this->status), route('projetos.index'), $parametros);

        return view('livewire.busca-projetos', ['projetos' => $projetos])
            ->title($termo === '' ? 'Buscar em todos os semestres' : "Busca: {$termo}");
    }
}
