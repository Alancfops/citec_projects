<?php

namespace App\Livewire;

use App\Livewire\Concerns\AlternaNaoFinalizado;
use App\Livewire\Concerns\Paginacao;
use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Quadro;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

// Quadro do semestre: tabela com busca, filtro, ordenação e paginação na URL, mais o painel lateral
// (detalhe, novo e editar projeto) também na URL (?projeto=ID, ?painel=novo|editar).
class QuadroProjetos extends Component
{
    use AlternaNaoFinalizado, Paginacao;

    #[Locked]
    public Quadro $quadro;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $status = '';

    // Finalidades escolhidas no filtro, na URL como lista separada por vírgula (ex.: tcc,uso_interno).
    #[Url(except: '')]
    public string $finalidade = '';

    // As mesmas finalidades como lista, ligada às caixas do menu.
    public array $finalidades = [];

    // Aviso depois de uma ação que tira o projeto do quadro (ex.: transferência).
    public string $aviso = '';

    #[Url(except: '')]
    public string $sort = '';

    #[Url(except: '')]
    public string $dir = '';

    #[Url(except: 1)]
    public $page = 1;

    // "tabela" (padrão, paginada) ou "etapas" (kanban: colunas pela etapa atual).
    #[Url(except: 'tabela')]
    public string $visao = 'tabela';

    // Etapa expandida no kanban (drill-down): só ela, em grade, com os cartões completos ("" = todas).
    #[Url(except: '')]
    public string $coluna = '';

    #[Url(history: true)]
    public $projeto = null;

    #[Url(except: '', history: true)]
    public string $painel = '';

    // Etapa inicial do projeto novo (o "+" de uma coluna do kanban).
    #[Url(except: '')]
    public string $etapa = '';

    // Raiz (sem quadro na rota): o vigente, criado na hora se o banco estiver vazio.
    public function mount(?Quadro $quadro = null): void
    {
        $this->quadro = $quadro?->exists ? $quadro : Quadro::vigenteOuCriar();
        $this->finalidades = $this->finalidadesValidas(explode(',', $this->finalidade));
        $this->finalidade = implode(',', $this->finalidades);
        $this->expandirColuna($this->coluna);
    }

    public function updatedFinalidades(): void
    {
        $this->finalidades = $this->finalidadesValidas($this->finalidades);
        $this->finalidade = implode(',', $this->finalidades);
        $this->page = 1;
    }

    // "Limpar" da janela de filtros do celular.
    public function limparFiltros(): void
    {
        $this->status = '';
        $this->limparFinalidades();
    }

    public function limparFinalidades(): void
    {
        $this->finalidades = [];
        $this->finalidade = '';
        $this->page = 1;
    }

    // Na ordem do menu, sem repetidas nem desconhecidas.
    private function finalidadesValidas(array $valores): array
    {
        return array_values(array_intersect([...Projeto::FINALIDADES, Projeto::FILTRO_SEM_FINALIDADE], $valores));
    }

    public function updatedQ(): void
    {
        $this->page = 1;
    }

    public function updatedStatus(): void
    {
        $this->page = 1;
    }

    // Clicar na coluna ativa inverte a direção; outra coluna começa ascendente. Volta para a página 1.
    public function ordenar(string $coluna): void
    {
        if (! in_array($coluna, Projeto::COLUNAS_ORDENAVEIS, true)) {
            return;
        }

        $this->dir = $coluna === $this->colunaOrdenada() && $this->dir !== 'desc' ? 'desc' : 'asc';
        $this->sort = $coluna;
        $this->page = 1;
    }

    public function mudarVisao(string $visao): void
    {
        if (in_array($visao, ['tabela', 'etapas'], true)) {
            $this->visao = $visao;
            $this->coluna = '';
            $this->page = 1;
        }
    }

    // Uma etapa ou "concluido"; "" volta para o quadro inteiro. Outro valor é ignorado.
    public function expandirColuna(string $chave): void
    {
        if ($chave === '' || Etapa::destinoValido($chave)) {
            $this->coluna = $chave;
        } elseif (! Etapa::destinoValido($this->coluna)) {
            $this->coluna = '';
        }
    }

    // Cartão solto em outra coluna do kanban: uma etapa ou "concluido" (mesma regra da trilha do projeto).
    public function moverProjeto(int $id, string $destino): void
    {
        $projeto = $this->quadro->projetos()->whereKey($id)->first();
        if (! $projeto || ! Etapa::destinoValido($destino)) {
            return;
        }

        $projeto->moverPara($destino === 'concluido' ? null : $destino);
    }

    // Painel de busca geral (busca-projetos) sobre o quadro, levando o termo já digitado aqui.
    public function buscar(): void
    {
        $this->projeto = null;
        $this->etapa = '';
        $this->painel = 'busca';
    }

    // Só abre projeto deste quadro. Também vem da busca geral (resultado deste quadro).
    #[On('abrir-projeto')]
    public function abrir(int $id): void
    {
        if ($this->quadro->projetos()->whereKey($id)->exists()) {
            $this->projeto = $id;
            $this->etapa = '';
            $this->painel = '';
        }
    }

    // O "+" de uma coluna do kanban já escolhe a etapa em que o projeto entra.
    public function novo(string $etapa = ''): void
    {
        $this->projeto = null;
        $this->etapa = Etapa::destinoValido($etapa) ? $etapa : '';
        $this->painel = 'novo';
    }

    public function importar(): void
    {
        $this->projeto = null;
        $this->etapa = '';
        $this->painel = 'importar';
    }

    // Importação concluída: tabela e contadores refletem os projetos novos no próximo render.
    #[On('projetos-importados')]
    public function aoImportar(): void {}

    public function editar(): void
    {
        if ($this->projetoAberto()) {
            $this->etapa = '';
            $this->painel = 'editar';
        }
    }

    public function fecharPainel(): void
    {
        $this->projeto = null;
        $this->etapa = '';
        $this->painel = '';
    }

    // Apaga o projeto aberto com as etapas (cascade no banco) e os anexos (com os arquivos, pelo model).
    public function excluir(): void
    {
        if ($projeto = $this->projetoAberto()) {
            DB::transaction(fn () => $projeto->delete());
            $this->fecharPainel();
            $this->aviso = "Projeto “{$projeto->nome}” excluído.";
        }
    }

    // Semestre que não pode sair: o botão continua à vista e o clique explica o motivo.
    public function excluirSemestre(): void
    {
        if ($motivo = $this->quadro->motivoParaNaoExcluir()) {
            $this->aviso = $motivo;

            return;
        }
        if ($this->quadro->excluir()) {
            session()->flash('aviso', "Semestre {$this->quadro} excluído.");
            $this->redirectRoute('raiz');

            return;
        }
        $this->aviso = $this->quadro->motivoParaNaoExcluir() ?? "Não foi possível excluir o semestre {$this->quadro}. Atualize a página e tente de novo.";
    }

    #[On('projeto-transferido')]
    public function aoTransferir(string $semestre): void
    {
        $this->fecharPainel();
        $this->aviso = "Projeto transferido para {$semestre}.";
    }

    #[On('projeto-salvo')]
    public function aoSalvar(int $id): void
    {
        $this->abrir($id);
    }

    // Etapa trocada no painel: status, linha e contadores são recalculados no próximo render.
    #[On('etapas-alteradas')]
    public function aoAlterarEtapas(): void {}

    public function alternarNaoFinalizado(): void
    {
        if ($projeto = $this->projetoAberto()) {
            $this->alternarNaoFinalizadoDe($projeto);
        }
    }

    public function colunaOrdenada(): string
    {
        return in_array($this->sort, Projeto::COLUNAS_ORDENAVEIS, true) ? $this->sort : 'nome';
    }

    // Busca, filtro, ordenação e página atuais, para os links (linha, painel, paginação) levarem junto.
    public function filtros(bool $comPagina = true): array
    {
        return array_filter([
            'q' => $this->q, 'status' => $this->status, 'finalidade' => $this->finalidade, 'sort' => $this->sort, 'dir' => $this->dir,
            'visao' => $this->visao === 'etapas' ? 'etapas' : null,
            'coluna' => $this->visao === 'etapas' ? $this->coluna : null,
            'page' => $comPagina && $this->page > 1 ? $this->page : null,
        ], fn ($valor) => $valor !== '' && $valor !== null);
    }

    private function projetoAberto(): ?Projeto
    {
        $id = filter_var($this->projeto, FILTER_VALIDATE_INT);

        return $id ? $this->quadro->projetos()->with(['etapas', 'quadroOrigem'])->whereKey($id)->first() : null;
    }

    public function render(): View
    {
        $consulta = $this->quadro->projetos()->getQuery()
            ->filtrar($this->q, $this->status, $this->sort, $this->dir, $this->finalidades)
            ->with('quadroOrigem');

        // Tabela: paginada. Etapas: o semestre inteiro (filtrado) agrupado pela etapa atual.
        if ($this->visao === 'etapas') {
            $projetos = null;
            $colunas = $this->colunasDoKanban($consulta->with('etapas')->get());
        } else {
            $projetos = $this->paginar($consulta, route('quadros.show', $this->quadro), $this->filtros(comPagina: false));
            $colunas = null;
        }

        $aberto = $this->projetoAberto();
        if (! $aberto) {
            $this->projeto = null;
        }

        return view('livewire.quadro-projetos', [
            'projetos' => $projetos,
            'colunas' => $colunas,
            'contagens' => $this->quadro->contagensPorStatus(),
            // Quantos o Exportar vai baixar (os filtros da tela, sem a paginação).
            'exportaveis' => (clone $consulta)->reorder()->count(),
            'quadros' => Quadro::recentesPrimeiro()->withCount('projetos')->get(),
            'aberto' => $aberto,
            'motivoExclusao' => $this->quadro->motivoParaNaoExcluir(),
        ])->title("Projetos {$this->quadro}");
    }

    // [chave => ['rotulo', 'numero' (null em Concluídos), 'projetos']], na ordem do fluxo.
    private function colunasDoKanban(Collection $projetos): array
    {
        $colunas = [];
        foreach (Etapa::ROTULOS_NOME as $nome => $rotulo) {
            $colunas[$nome] = ['rotulo' => $rotulo, 'numero' => count($colunas) + 1, 'projetos' => collect()];
        }
        $colunas['concluido'] = ['rotulo' => 'Concluídos', 'numero' => null, 'projetos' => collect()];

        foreach ($projetos as $projeto) {
            $colunas[$projeto->etapaAtual()?->nome ?? 'concluido']['projetos']->push($projeto);
        }

        return $colunas;
    }
}
