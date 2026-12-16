<?php

namespace App\Livewire;

use App\Livewire\Concerns\ConfereAcessoAoProjeto;
use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Quadro;
use App\Models\Recado;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Formulário de novo projeto / editar projeto, dentro do painel do quadro. Status não entra aqui:
// projeto novo começa "Não iniciado" e depois segue as etapas.
class FormularioProjeto extends Component
{
    use ConfereAcessoAoProjeto;

    // Só abre para quem tem a permissão; o boot roda na montagem e em cada ação.
    public function boot(): void
    {
        $this->authorize('editar_projetos');
    }

    private const CAMPOS = ['nome', 'nome_app', 'professores_texto', 'aluno_solicitante', 'devs_texto', 'curso_setor_solicitante',
        'finalidade', 'finalidade_outro', 'orientador', 'logins_texto'];

    // Matrículas são só da CITEC (Gate matriculas): para os outros o campo não carrega (não vai no estado do
    // componente), não valida e não grava — o valor salvo no projeto fica como está.
    private function campos(): array
    {
        return Gate::allows('matriculas') ? self::CAMPOS : array_values(array_diff(self::CAMPOS, ['logins_texto']));
    }

    #[Locked]
    public Quadro $quadro;

    #[Locked]
    public ?Projeto $projeto = null;

    public ?string $nome = '';

    // Nome curto do app (ex.: "Sênior teste funcional"); o nome fica com o título do projeto.
    public ?string $nome_app = '';

    // Professor(es)/cliente(s) separados por vírgula, como os devs.
    public ?string $professores_texto = '';

    public ?string $aluno_solicitante = '';

    public ?string $devs_texto = '';

    public ?string $curso_setor_solicitante = '';

    public ?string $finalidade = '';

    public ?string $finalidade_outro = '';

    public ?string $orientador = '';

    // Matrículas e usuários CESMAC com acesso ao projeto (Desenvolvedor e Cliente), separados por vírgula.
    public ?string $logins_texto = '';

    // Só no projeto novo: vira o primeiro recado das observações (depois, recados se escrevem na janela).
    public ?string $observacao = '';

    // Só no projeto novo: a etapa em que ele entra (as anteriores ficam concluídas). "concluido" = todas.
    public string $etapa = '';

    public function mount(Quadro $quadro, ?Projeto $projeto = null, string $etapa = ''): void
    {
        abort_if($projeto && $projeto->quadro_id !== $quadro->id, 404);
        $this->etapa = Etapa::destinoValido($etapa) ? $etapa : Etapa::NOMES[0];

        if ($projeto) {
            foreach ($this->campos() as $campo) {
                $this->{$campo} = $projeto->{$campo};
            }
        }
    }

    public function salvar(): void
    {
        $campos = $this->campos();
        foreach (Projeto::normalizarEntrada($this->only($campos)) as $campo => $valor) {
            $this->{$campo} = $valor;
        }

        $novo = ! $this->projeto;
        $this->observacao = $novo ? trim((string) $this->observacao) : '';
        $regras = array_intersect_key(Projeto::regras($this->quadro, $this->projeto), array_flip($campos))
            + ($novo ? ['observacao' => ['nullable', 'string', 'max:'.Recado::MAXIMO]] : []);

        try {
            $dados = $this->validate($regras, Projeto::mensagens());
        } catch (ValidationException $erro) {
            $this->dispatch('formulario-com-erro'); // o foco vai para o primeiro campo inválido
            throw $erro;
        }

        unset($dados['observacao']);
        // Criar já numa etapa adiantada muda as etapas como "Mudar etapas": só quem pode mudar todas elas.
        $bloqueadas = $novo ? auth()->user()->etapasQueNaoPodeMudar(Etapa::alteradasAoCriarEm($this->etapa)) : [];
        if ($bloqueadas !== []) {
            $this->addError('etapa', Etapa::semPermissaoPara($bloqueadas).'. Crie o projeto em '.Etapa::ROTULOS_NOME[Etapa::NOMES[0]].'.');
            $this->dispatch('formulario-com-erro');

            return;
        }
        $projeto = $this->projeto ?? new Projeto;
        $projeto->fill($dados);
        // Criar e já levar à etapa escolhida: tudo ou nada, para não sobrar projeto na etapa errada.
        DB::transaction(function () use ($novo, $projeto) {
            $this->quadro->projetos()->save($projeto);
            if ($novo && Etapa::destinoValido($this->etapa) && $this->etapa !== Etapa::NOMES[0]) {
                $projeto->moverPara($this->etapa === 'concluido' ? null : $this->etapa);
            }
            if ($novo && $this->observacao !== '') {
                $projeto->adicionarRecado($this->observacao, auth()->user());
            }
        });

        $this->dispatch('projeto-salvo', id: $projeto->id);
    }

    public function render(): View
    {
        return view('livewire.formulario-projeto');
    }
}
