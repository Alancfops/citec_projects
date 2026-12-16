<?php

namespace App\Livewire;

use App\Models\Quadro;
use App\Planilhas\ImportadorProjetos;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

// Importar planilha no painel do quadro: escolher o semestre e o arquivo → prévia (novos, que vão ser completados, já
// existentes, faltando dados, erros) → confirmar. Nada é gravado antes da confirmação. O semestre só pode ser um que já existe.
class ImportarProjetos extends Component
{
    use WithFileUploads;

    // Só abre para quem tem a permissão; o boot roda na montagem e em cada ação.
    public function boot(): void
    {
        $this->authorize('importar');
    }

    // O quadro aberto (de onde o painel veio); o destino pode ser outro semestre.
    #[Locked]
    public Quadro $quadro;

    // Id do semestre escolhido no select; começa com o quadro aberto. Tipo mixed para que um valor adulterado
    // ("abc", uma lista) caia na validação, não num TypeError.
    public mixed $semestre = null;

    // Semestre da prévia, travado: é o único que importar() usa, mesmo que o select mude depois.
    #[Locked]
    public ?int $destinoId = null;

    /** @var TemporaryUploadedFile|null */
    public $arquivo = null;

    #[Locked]
    public string $etapa = 'escolher'; // escolher | previa | concluida

    #[Locked]
    public string $nomeArquivo = '';

    // Prévia já conferida no servidor; travada para o navegador não trocar o que será gravado.
    #[Locked]
    public array $novos = [];

    #[Locked]
    public array $atualizados = [];

    #[Locked]
    public array $existentes = [];

    #[Locked]
    public array $erros = [];

    #[Locked]
    public array $errosGerais = [];

    // Linhas ainda sem o nome do projeto: aparecem na prévia com o que falta, não são importadas.
    #[Locked]
    public array $faltando = [];

    #[Locked]
    public array $colunasIgnoradas = [];

    #[Locked]
    public array $colunasLidas = [];

    #[Locked]
    public int $importados = 0;

    // Projetos existentes completados na confirmação (alunos, matrículas ou campos vazios).
    #[Locked]
    public int $alterados = 0;

    private const SEMESTRE_INVALIDO = 'Escolha um dos semestres da lista.';

    private const VIOLACAO_DE_CHAVE_ESTRANGEIRA = '23503'; // SQLSTATE do Postgres

    public function mount(): void
    {
        $this->semestre = $this->quadro->id;
    }

    public function updatedArquivo(ImportadorProjetos $importador): void
    {
        $this->validate(
            [
                'semestre' => ['required', 'integer', 'exists:quadros,id'],
                'arquivo' => ['required', 'file', 'max:5120', 'extensions:csv,txt,xlsx'],
            ],
            [
                'semestre.*' => self::SEMESTRE_INVALIDO,
                'arquivo.max' => 'O arquivo pode ter no máximo 5 MB.',
                'arquivo.*' => 'Envie uma planilha .xlsx ou .csv.',
            ],
        );

        // Pode ter sido apagado logo depois da validação.
        $destino = Quadro::find($this->semestre);
        if ($destino === null) {
            $this->addError('semestre', self::SEMESTRE_INVALIDO);

            return;
        }

        $extensao = strtolower($this->arquivo->getClientOriginalExtension());
        $resultado = $importador->analisar($destino, $importador->lerArquivo($this->arquivo->getRealPath(), $extensao),
            comMatriculas: Gate::allows('editar_projetos'), por: auth()->user());

        $this->destinoId = $destino->id;
        $this->nomeArquivo = $this->arquivo->getClientOriginalName();
        $this->novos = $resultado->novos;
        $this->atualizados = $resultado->atualizados;
        $this->existentes = $resultado->existentes;
        $this->erros = $resultado->erros;
        $this->errosGerais = $resultado->errosGerais;
        $this->faltando = $resultado->faltando;
        $this->colunasIgnoradas = $resultado->colunasIgnoradas;
        $this->colunasLidas = $resultado->colunasLidas;
        $this->etapa = 'previa';
        $this->arquivo->delete();
        $this->arquivo = null;
    }

    // Trocar o semestre apaga o erro dele. Arquivo já enviado mas recusado por semestre inválido: corrigir o
    // semestre analisa de novo, sem reenviar.
    public function updatedSemestre(ImportadorProjetos $importador): void
    {
        $this->resetValidation('semestre');
        if ($this->arquivo !== null && $this->etapa === 'escolher') {
            $this->updatedArquivo($importador);
        }
    }

    public function importar(ImportadorProjetos $importador): void
    {
        if ($this->etapa !== 'previa' || ($this->novos === [] && $this->atualizados === [])) {
            return;
        }
        // A permissão pode ter mudado entre a prévia e a confirmação.
        abort_if(collect($this->novos)->contains(fn (array $novo) => $importador->recusasPorPermissao($novo, auth()->user()) !== []), 403);

        // O semestre pode ter sido apagado depois da prévia (antes da busca, ou entre ela e a gravação, quando a
        // chave estrangeira recusa e a transação do importador desfaz tudo): volta para a escolha sem gravar nada.
        $destino = Quadro::find($this->destinoId);
        if ($destino === null) {
            $this->semestreSumiu();

            return;
        }

        try {
            ['importados' => $this->importados, 'atualizados' => $this->alterados] = $importador->importar($destino, $this->novos, $this->atualizados);
        } catch (QueryException $erro) {
            if (($erro->errorInfo[0] ?? null) !== self::VIOLACAO_DE_CHAVE_ESTRANGEIRA) {
                throw $erro;
            }
            $this->semestreSumiu();

            return;
        }

        $this->etapa = 'concluida';
        // Só o quadro aberto está na tela; importar para outro semestre não tem o que recarregar.
        if ($destino->is($this->quadro)) {
            $this->dispatch('projetos-importados');
        }
    }

    private function semestreSumiu(): void
    {
        $this->recomecar();
        $this->addError('semestre', self::SEMESTRE_INVALIDO);
    }

    // Mantém o semestre escolhido: quem recomeça costuma importar outra planilha para o mesmo semestre.
    public function recomecar(): void
    {
        $this->reset('arquivo', 'destinoId', 'nomeArquivo', 'novos', 'atualizados', 'existentes', 'erros', 'errosGerais', 'faltando', 'colunasIgnoradas', 'colunasLidas', 'importados', 'alterados');
        $this->etapa = 'escolher';
        $this->resetValidation();
    }

    public function render(): View
    {
        $semestres = Quadro::recentesPrimeiro()->get();

        return view('livewire.importar-projetos', [
            'semestres' => $semestres,
            // Na prévia e no concluído, o semestre travado; antes disso, o escolhido no select (null se inválido).
            'destino' => $semestres->firstWhere('id', $this->destinoId ?? $this->semestre),
        ]);
    }
}
