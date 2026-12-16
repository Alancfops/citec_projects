<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfereAcessoAoProjeto;
use App\Models\Projeto;
use App\Models\Quadro;
use App\Planilhas\ColunasProjeto;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

// "Transferir para outro semestre", na janela do projeto: escolhe o semestre e confirma.
class TransferirProjeto extends Component
{
    use ConfereAcessoAoProjeto;

    // Só abre para quem tem a permissão; o boot roda na montagem e em cada ação.
    public function boot(): void
    {
        $this->authorize('transferir_projetos');
    }

    #[Locked]
    public Projeto $projeto;

    public bool $aberto = false;

    public $destino = '';

    public function abrir(): void
    {
        $this->aberto = true;
    }

    public function cancelar(): void
    {
        $this->reset('aberto', 'destino');
        $this->resetValidation();
    }

    public function transferir(): void
    {
        $destino = filter_var($this->destino, FILTER_VALIDATE_INT) ? Quadro::find($this->destino) : null;

        if (! $destino) {
            $this->addError('destino', 'Escolha o semestre de destino.');

            return;
        }
        if ($destino->id === $this->projeto->quadro_id) {
            $this->addError('destino', 'O projeto já está nesse semestre.');

            return;
        }
        $nome = ColunasProjeto::normalizar($this->projeto->nome);
        if ($destino->projetos()->pluck('nome')->contains(fn ($outro) => ColunasProjeto::normalizar($outro) === $nome)) {
            $this->addError('destino', "Já existe um projeto chamado “{$this->projeto->nome}” em {$destino}.");

            return;
        }
        // No destino, o nome não pode ser o app de outro projeto, nem o app o nome ou o app de outro (Projeto::regras()).
        if (Projeto::emUsoNoQuadro($destino, $this->projeto->nome, ['nome_app'])
            || Projeto::emUsoNoQuadro($destino, $this->projeto->nome_app, ['nome', 'nome_app'])) {
            $this->addError('destino', "O nome ou o nome do app de “{$this->projeto->nome}” já é usado por outro projeto em {$destino}.");

            return;
        }

        $this->projeto->transferirPara($destino);
        $this->dispatch('projeto-transferido', semestre: (string) $destino);
    }

    public function render(): View
    {
        return view('livewire.transferir-projeto', [
            'semestres' => $this->aberto ? Quadro::recentesPrimeiro()->whereKeyNot($this->projeto->quadro_id)->get() : collect(),
        ]);
    }
}
