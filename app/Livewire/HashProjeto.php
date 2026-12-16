<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfereAcessoAoProjeto;
use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

// Hash do projeto (janela do projeto, coluna da esquerda): texto livre, editável no lugar, para consulta interna
// e para o balanço de quais projetos concluídos já geraram hash. Só aparece com o status Concluído e só para
// quem edita projetos; reaberto, o hash continua gravado e só fica escondido.
class HashProjeto extends Component
{
    use ConfereAcessoAoProjeto;

    public const MAXIMO = 500;

    public const SO_CONCLUIDO = 'O projeto não está concluído: o hash só é salvo em projeto concluído.';

    #[Locked]
    public Projeto $projeto;

    public bool $editando = false;

    public ?string $hash = null;

    public function mount(): void
    {
        $this->sincronizar();
    }

    public function editar(): void
    {
        $this->authorize('editar_projetos');
        $this->hash = $this->projeto->hash;
        $this->editando = true;
    }

    public function cancelar(): void
    {
        $this->sincronizar();
        $this->editando = false;
        $this->resetValidation();
    }

    public function salvar(): void
    {
        $this->authorize('editar_projetos');
        $hash = trim((string) $this->hash);
        $this->hash = $hash === '' ? null : $hash;
        $this->validate(['hash' => ['nullable', 'string', 'max:'.self::MAXIMO]], [], ['hash' => 'hash']);
        // Só projeto concluído tem hash (ação forjada, ou o projeto reaberto por outra pessoa durante a edição).
        $this->projeto->refresh();
        if ($this->projeto->status !== 'concluido') {
            $this->addError('hash', self::SO_CONCLUIDO);

            return;
        }

        $this->projeto->update(['hash' => $this->hash]);
        $this->editando = false;
    }

    // Etapa alterada ou "Não finalizado" marcado na mesma janela: o status pode ter virado (ou deixado de ser)
    // Concluído.
    #[On('etapas-alteradas')]
    #[On('status-alterado')]
    public function atualizar(): void
    {
        $this->projeto->refresh();
        if (! $this->visivel()) {
            $this->editando = false;
            $this->resetValidation();
        }
        if (! $this->editando) {
            $this->sincronizar();
        }
    }

    // Concluído e a conta edita projetos.
    private function visivel(): bool
    {
        return $this->projeto->status === 'concluido' && Gate::allows('editar_projetos');
    }

    // A propriedade vai no estado do componente (HTML da página): o hash só sai do servidor quando a seção aparece.
    private function sincronizar(): void
    {
        $this->hash = $this->visivel() ? $this->projeto->hash : null;
    }

    public function render(): View
    {
        return view('livewire.hash-projeto', ['visivel' => $this->visivel()]);
    }
}
