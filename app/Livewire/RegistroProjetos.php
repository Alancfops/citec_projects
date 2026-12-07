<?php

namespace App\Livewire;

use App\Livewire\Concerns\AlternaNaoFinalizado;
use App\Models\Projeto;
use App\Models\Quadro;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

// Área "Acompanhar publicação": os projetos concluídos do semestre no registro de software. Tabela
// (com a etapa escolhida na própria linha) ou colunas pela etapa do registro, com busca e filtro na URL.
// O projeto abre na mesma janela do quadro de desenvolvimento, por cima do registro (?projeto=ID).
class RegistroProjetos extends Component
{
    use AlternaNaoFinalizado;

    #[Locked]
    public Quadro $quadro;

    #[Url(except: '')]
    public string $q = '';

    // Filtro da tabela por etapa do registro ("" = todas).
    #[Url(except: '')]
    public string $etapa = '';

    // "tabela" (padrão) ou "etapas" (colunas pela etapa do registro).
    #[Url(except: 'tabela')]
    public string $visao = 'tabela';

    // Etapa expandida nas colunas (drill-down): só ela, em grade, com os cartões completos ("" = todas).
    #[Url(except: '')]
    public string $coluna = '';

    // Painel de busca geral sobre o registro (?painel=busca), como no quadro de desenvolvimento.
    #[Url(except: '', history: true)]
    public string $painel = '';

    // Projeto aberto na janela (detalhe ou, com ?painel=editar, o formulário).
    #[Url(history: true)]
    public $projeto = null;

    // Aviso depois de uma ação que tira o projeto da tela (exclusão, transferência).
    public string $aviso = '';

    // Sem quadro na rota: o vigente, criado na hora se o banco estiver vazio.
    public function mount(?Quadro $quadro = null): void
    {
        $this->quadro = $quadro?->exists ? $quadro : Quadro::inicialPara(auth()->user());
        $this->expandirColuna($this->coluna);
    }

    public function mudarVisao(string $visao): void
    {
        if (in_array($visao, ['tabela', 'etapas'], true)) {
            $this->visao = $visao;
            $this->coluna = '';
        }
    }

    // Uma etapa do registro; "" volta para todas as colunas. Outro valor é ignorado.
    public function expandirColuna(string $chave): void
    {
        if ($chave === '' || in_array($chave, Projeto::ETAPAS_REGISTRO, true)) {
            $this->coluna = $chave;
        } elseif (! in_array($this->coluna, Projeto::ETAPAS_REGISTRO, true)) {
            $this->coluna = '';
        }
    }

    public function buscar(): void
    {
        $this->projeto = null;
        $this->painel = 'busca';
    }

    // Só abre projeto deste semestre (o "Cancelar" do formulário também volta por aqui).
    public function abrir(int $id): void
    {
        if ($this->projetosVisiveis()->whereKey($id)->exists()) {
            $this->projeto = $id;
            $this->painel = '';
        }
    }

    public function editar(): void
    {
        $this->authorize('editar_projetos');
        if ($this->projetoAberto()) {
            $this->painel = 'editar';
        }
    }

    // Fecha a janela; busca, filtro e visão do registro continuam.
    public function fecharPainel(): void
    {
        $this->projeto = null;
        $this->painel = '';
    }

    public function excluir(): void
    {
        $this->authorize('excluir_projetos');
        if ($projeto = $this->projetoAberto()) {
            DB::transaction(fn () => $projeto->delete());
            $this->fecharPainel();
            $this->aviso = "Projeto “{$projeto->nome}” excluído.";
        }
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

    // Etapa trocada na janela: o projeto pode entrar ou sair do registro no próximo render.
    #[On('etapas-alteradas')]
    public function aoAlterarEtapas(): void {}

    public function alternarNaoFinalizado(): void
    {
        $this->authorize('editar_projetos');
        if ($projeto = $this->projetoAberto()) {
            $this->alternarNaoFinalizadoDe($projeto);
        }
    }

    // Etapa escolhida na tabela ou cartão solto em outra coluna. Ignora projeto fora deste registro.
    public function moverRegistro(int $id, string $etapa): void
    {
        $this->authorize('mudar_etapas_registro');
        $projeto = $this->consulta()->whereKey($id)->first();
        if ($projeto && in_array($etapa, Projeto::ETAPAS_REGISTRO, true)) {
            $projeto->moverRegistroPara($etapa);
            $this->dispatch('registro-alterado'); // a linha Registro da janela aberta mostra a fase nova
        }
    }

    // Busca, filtro e visão atuais, para os links levarem junto.
    public function filtros(): array
    {
        return array_filter([
            'q' => $this->q, 'etapa' => $this->etapa,
            'visao' => $this->visao === 'etapas' ? 'etapas' : null,
            'coluna' => $this->visao === 'etapas' ? $this->coluna : null,
        ], fn ($valor) => $valor !== '' && $valor !== null);
    }

    // Qualquer projeto do semestre: mudando a etapa na janela, ele pode sair do registro e a janela continua.
    private function projetoAberto(): ?Projeto
    {
        $id = filter_var($this->projeto, FILTER_VALIDATE_INT);

        return $id ? $this->projetosVisiveis()->with(['etapas', 'quadroOrigem'])->whereKey($id)->first() : null;
    }

    // Os projetos do semestre que a conta enxerga (Desenvolvedor e Cliente: só os ligados a ela).
    private function projetosVisiveis(): HasMany
    {
        return $this->quadro->projetosVisiveisPara(auth()->user());
    }

    private function consulta(): Builder
    {
        return $this->projetosVisiveis()->getQuery()->emRegistro();
    }

    // Quantos estão em cada etapa, no semestre inteiro (independe da busca), numa consulta só.
    private function contagens(): array
    {
        $etapaOuPrimeira = "coalesce(etapa_registro, '".Projeto::ETAPAS_REGISTRO[0]."')";
        $porEtapa = $this->consulta()->toBase()->selectRaw("{$etapaOuPrimeira} as etapa, count(*) as total")
            ->groupByRaw($etapaOuPrimeira)->pluck('total', 'etapa');

        return array_combine(Projeto::ETAPAS_REGISTRO, array_map(fn ($etapa) => (int) ($porEtapa[$etapa] ?? 0), Projeto::ETAPAS_REGISTRO));
    }

    public function render(): View
    {
        $projetos = $this->consulta()->buscar($this->q)->ordenarPor('nome', 'asc')->with('quadroOrigem');

        // Tabela: filtrada pela etapa escolhida. Etapas: todas, agrupadas em colunas.
        if ($this->visao === 'etapas') {
            $lista = null;
            $colunas = $this->colunas($projetos->get());
        } else {
            $lista = $projetos->naEtapaDoRegistro($this->etapa)->get();
            $colunas = null;
        }

        // Aqui só há o detalhe, a busca e o editar (este com a permissão); o resto da URL é ignorado.
        if (! in_array($this->painel, ['', 'busca', 'editar'], true) || ! QuadroProjetos::painelPermitido($this->painel)) {
            $this->painel = '';
        }

        return view('livewire.registro-projetos', [
            'projetos' => $lista,
            'colunas' => $colunas,
            'contagens' => $this->contagens(),
            'aberto' => $this->projetoAberto(),
            // Quantos o Exportar vai baixar (a busca e a etapa da tela).
            'exportaveis' => $this->consulta()->buscar($this->q)->naEtapaDoRegistro($this->etapa)->count(),
            // No menu, cada semestre mostra quantos estão no registro (não o total de projetos).
            'quadros' => Quadro::doMenu(auth()->user(), $this->quadro, ['projetos as registro_count' => fn ($consulta) => $consulta->emRegistro()]),
        ])->title("Registro de software {$this->quadro}");
    }

    // [etapa => ['rotulo', 'numero', 'projetos']], na ordem do registro.
    private function colunas(Collection $projetos): array
    {
        $colunas = [];
        foreach (Projeto::ROTULOS_ETAPA_REGISTRO as $etapa => $rotulo) {
            $colunas[$etapa] = ['rotulo' => $rotulo, 'numero' => count($colunas) + 1, 'projetos' => collect()];
        }
        foreach ($projetos as $projeto) {
            $colunas[$projeto->etapaRegistro()]['projetos']->push($projeto);
        }

        return $colunas;
    }
}
