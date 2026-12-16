<?php

namespace App\Livewire;

use App\Livewire\Concerns\Paginacao;
use App\Models\Projeto;
use App\Models\Publicacao;
use App\Models\Quadro;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

// Aba Publicações (só CITEC): os projetos concluídos de todos os semestres e como cada um foi publicado
// (Android, iOS, Web) e registrado no INPI. Edição por linha: "Editar" abre os campos daquela linha.
class Publicacoes extends Component
{
    use Paginacao;

    // Id do quadro do semestre filtrado; '' (ou um id que não existe) = todos.
    #[Url(except: '')]
    public string $semestre = '';

    // Busca no nome do projeto (sem acento/maiúsculas).
    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 1)]
    public $page = 1;

    // Projeto com a linha aberta para edição (null = nenhum). Só muda pelo editar/cancelar/salvar.
    #[Locked]
    public ?int $editando = null;

    public array $form = [];

    // Projeto com o detalhe aberto por cima da aba ('' = nenhum); só abre um concluído (um da aba).
    #[Url(except: '', history: true)]
    public $projeto = '';

    // A aba toda é da CITEC: a página e cada ação conferem (a rota também confere).
    public function boot(): void
    {
        $this->authorize('ver_publicacoes');
    }

    public function mount(): void
    {
        $this->form = $this->formVazio();
    }

    public function updated(string $propriedade): void
    {
        if (in_array($propriedade, ['semestre', 'q'], true)) {
            $this->page = 1;
        }
    }

    public function abrir(int $id): void
    {
        $this->projeto = (string) $id;
    }

    public function fecharPainel(): void
    {
        $this->projeto = '';
    }

    // Só re-renderiza: se o projeto deixou de estar concluído pelo painel, sai da lista e o painel fecha.
    #[On('etapas-alteradas')]
    public function aoAlterarEtapas(): void {}

    public function editar(int $projetoId): void
    {
        $projeto = Publicacao::projetosConcluidos()->findOrFail($projetoId);

        $this->resetValidation();
        $this->form = $projeto->publicacao?->only(Publicacao::CAMPOS) ?? $this->formVazio();
        $this->editando = $projeto->id;
    }

    public function cancelar(): void
    {
        $this->editando = null;
        $this->form = $this->formVazio();
        $this->resetValidation();
    }

    public function salvar(): void
    {
        // Reaberto enquanto a linha estava aberta: saiu da aba, não há o que salvar.
        $projeto = $this->editando === null ? null : Publicacao::projetosConcluidos()->find($this->editando);
        if (! $projeto) {
            $this->cancelar();

            return;
        }

        $this->form = [...$this->formVazio(), ...Publicacao::normalizar(array_intersect_key($this->form, $this->formVazio()))];
        $dados = $this->validate(Publicacao::regras('form.'), Publicacao::mensagens('form.'))['form'];

        $projeto->publicacao()->updateOrCreate([], $dados);
        $this->cancelar();
    }

    public function render(): View
    {
        $quadro = Publicacao::quadroDoFiltro($this->semestre);
        $projetos = $this->paginar(Publicacao::projetosConcluidos($quadro, $this->q), route('publicacoes'),
            array_filter(['semestre' => $quadro ? (string) $quadro->id : '', 'q' => $this->q], fn ($valor) => $valor !== ''));

        $aberto = $this->projetoAberto();
        if (! $aberto) {
            $this->projeto = '';
        }

        return view('livewire.publicacoes', [
            'projetos' => $projetos,
            'semestres' => Quadro::recentesPrimeiro()->get(['id', 'semestre']),
            'exportaveis' => $projetos->total(),
            'aberto' => $aberto,
        ])->title('Publicações');
    }

    private function projetoAberto(): ?Projeto
    {
        $id = filter_var($this->projeto, FILTER_VALIDATE_INT);

        return $id ? Publicacao::projetosConcluidos()->with(['etapas', 'quadroOrigem'])->whereKey($id)->first() : null;
    }

    private function formVazio(): array
    {
        return array_fill_keys(Publicacao::CAMPOS, null);
    }
}
