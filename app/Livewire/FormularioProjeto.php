<?php

namespace App\Livewire;

use App\Models\Projeto;
use App\Models\Quadro;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Formulário de novo projeto / editar projeto, dentro do painel do quadro. Status não entra aqui:
// projeto novo começa "Não iniciado" e depois segue as etapas.
class FormularioProjeto extends Component
{
    private const CAMPOS = ['nome', 'professor_cliente', 'aluno_solicitante', 'devs_texto', 'curso_setor_solicitante',
        'finalidade', 'finalidade_outro', 'orientador', 'observacao'];

    #[Locked]
    public Quadro $quadro;

    #[Locked]
    public ?Projeto $projeto = null;

    public ?string $nome = '';

    public ?string $professor_cliente = '';

    public ?string $aluno_solicitante = '';

    public ?string $devs_texto = '';

    public ?string $curso_setor_solicitante = '';

    public ?string $finalidade = '';

    public ?string $finalidade_outro = '';

    public ?string $orientador = '';

    public ?string $observacao = '';

    public function mount(Quadro $quadro, ?Projeto $projeto = null): void
    {
        abort_if($projeto && $projeto->quadro_id !== $quadro->id, 404);

        if ($projeto) {
            foreach (self::CAMPOS as $campo) {
                $this->{$campo} = $projeto->{$campo};
            }
        }
    }

    public function salvar(): void
    {
        foreach (Projeto::normalizarEntrada($this->only(self::CAMPOS)) as $campo => $valor) {
            $this->{$campo} = $valor;
        }

        try {
            $dados = $this->validate(Projeto::regras(), Projeto::mensagens());
        } catch (ValidationException $erro) {
            $this->dispatch('formulario-com-erro'); // o foco vai para o primeiro campo inválido
            throw $erro;
        }

        $projeto = $this->projeto ?? new Projeto;
        $projeto->fill($dados);
        $this->quadro->projetos()->save($projeto);

        $this->dispatch('projeto-salvo', id: $projeto->id);
    }

    public function render(): View
    {
        return view('livewire.formulario-projeto');
    }
}
