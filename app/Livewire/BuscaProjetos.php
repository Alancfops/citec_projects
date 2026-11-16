<?php

namespace App\Livewire;

use App\Livewire\Concerns\Paginacao;
use App\Models\Projeto;
use App\Models\Quadro;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

// Busca geral, no painel lateral do quadro (?painel=busca). Procura neste semestre ou em todos; sem
// termo, lista os projetos do alcance escolhido em vez de uma tela vazia. Os parâmetros têm nome
// próprio na URL (busca, busca_status...) para não se misturar com a busca e o filtro do quadro.
// Na área de registro, só os concluídos (sem filtro de status) e o resultado abre no registro.
class BuscaProjetos extends Component
{
    use Paginacao;

    // Semestre do quadro aberto: o alcance "semestre".
    #[Locked]
    public Quadro $quadro;

    // "desenvolvimento" ou "registro": de qual área o painel foi aberto.
    #[Locked]
    public string $area = 'desenvolvimento';

    #[Url(as: 'busca', except: '')]
    public string $q = '';

    #[Url(as: 'busca_status', except: '')]
    public string $status = '';

    #[Url(as: 'busca_escopo', except: 'todos')]
    public string $escopo = 'todos';

    #[Url(as: 'busca_pagina', except: 1)]
    public $page = 1;

    protected function nomeDaPagina(): string
    {
        return 'busca_pagina';
    }

    protected function eventoDaPagina(): string
    {
        return 'pagina-busca-trocada';
    }

    // $termo: o que já estava digitado na busca do quadro ao abrir o painel; vale mais que o da URL.
    public function mount(Quadro $quadro, string $termo = '', string $area = 'desenvolvimento'): void
    {
        $this->quadro = $quadro;
        $this->area = $area === 'registro' ? 'registro' : 'desenvolvimento';
        $this->q = $termo !== '' ? $termo : $this->q;
        if (! in_array($this->escopo, ['semestre', 'todos'], true)) {
            $this->escopo = 'todos';
        }
    }

    public function updated(string $propriedade): void
    {
        if (in_array($propriedade, ['q', 'status', 'escopo'], true)) {
            $this->page = 1;
        }
    }

    public function noRegistro(): bool
    {
        return $this->area === 'registro';
    }

    // Desenvolvimento: projeto deste quadro abre na janela, sem recarregar; de outro semestre, vai para o
    // quadro dele. Registro: vai para o registro do semestre dele, já buscando pelo nome.
    public function abrir(int $id): void
    {
        $projeto = Projeto::visiveisPara(auth()->user())->find($id);
        if (! $projeto) {
            return;
        }

        if ($this->noRegistro()) {
            $this->redirectRoute('quadros.registro', ['quadro' => $projeto->quadro_id, 'q' => $projeto->nome]);

            return;
        }

        if ($projeto->quadro_id === $this->quadro->id) {
            $this->dispatch('abrir-projeto', id: $projeto->id);
        } else {
            $this->redirectRoute('quadros.show', ['quadro' => $projeto->quadro_id, 'projeto' => $projeto->id]);
        }
    }

    public function render(): View
    {
        $consulta = Projeto::buscaGeral(trim($this->q), $this->noRegistro() ? null : $this->status)
            ->visiveisPara(auth()->user())
            ->when($this->noRegistro(), fn ($consulta) => $consulta->emRegistro())
            ->when($this->escopo === 'semestre', fn ($consulta) => $consulta->where('projetos.quadro_id', $this->quadro->id));
        $parametros = array_filter([
            'painel' => 'busca', 'busca' => $this->q, 'busca_status' => $this->status,
            'busca_escopo' => $this->escopo === 'todos' ? '' : $this->escopo,
        ], fn ($valor) => $valor !== '');

        return view('livewire.busca-projetos', [
            'projetos' => $this->paginar($consulta, route($this->noRegistro() ? 'quadros.registro' : 'quadros.show', $this->quadro), $parametros),
        ]);
    }
}
