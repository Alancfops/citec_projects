<?php

namespace App\Livewire;

use App\Models\Quadro;
use App\Planilhas\ImportadorProjetos;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

// Importar planilha no painel do quadro: escolher o arquivo → prévia (novos, que ganham alunos, já existentes, erros) →
// confirmar. Nada é gravado antes da confirmação.
class ImportarProjetos extends Component
{
    use WithFileUploads;

    // Só abre para quem tem a permissão; o boot roda na montagem e em cada ação.
    public function boot(): void
    {
        $this->authorize('importar');
    }

    #[Locked]
    public Quadro $quadro;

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

    #[Locked]
    public array $colunasIgnoradas = [];

    #[Locked]
    public array $colunasLidas = [];

    #[Locked]
    public int $importados = 0;

    // Projetos existentes que ganharam alunos na confirmação.
    #[Locked]
    public int $alterados = 0;

    public function updatedArquivo(ImportadorProjetos $importador): void
    {
        $this->validate(
            ['arquivo' => ['required', 'file', 'max:5120', 'extensions:csv,txt,xlsx']],
            ['arquivo.max' => 'O arquivo pode ter no máximo 5 MB.', 'arquivo.*' => 'Envie uma planilha .xlsx ou .csv.'],
        );

        $extensao = strtolower($this->arquivo->getClientOriginalExtension());
        $resultado = $importador->analisar($this->quadro, $importador->lerArquivo($this->arquivo->getRealPath(), $extensao),
            comMatriculas: Gate::allows('editar_projetos'));

        $this->nomeArquivo = $this->arquivo->getClientOriginalName();
        $this->novos = $resultado->novos;
        $this->atualizados = $resultado->atualizados;
        $this->existentes = $resultado->existentes;
        $this->erros = $resultado->erros;
        $this->errosGerais = $resultado->errosGerais;
        $this->colunasIgnoradas = $resultado->colunasIgnoradas;
        $this->colunasLidas = $resultado->colunasLidas;
        $this->etapa = 'previa';
        $this->arquivo->delete();
        $this->arquivo = null;
    }

    public function importar(ImportadorProjetos $importador): void
    {
        if ($this->etapa !== 'previa' || ($this->novos === [] && $this->atualizados === [])) {
            return;
        }

        ['importados' => $this->importados, 'atualizados' => $this->alterados] = $importador->importar($this->quadro, $this->novos, $this->atualizados);
        $this->etapa = 'concluida';
        $this->dispatch('projetos-importados');
    }

    public function recomecar(): void
    {
        $this->reset('arquivo', 'nomeArquivo', 'novos', 'atualizados', 'existentes', 'erros', 'errosGerais', 'colunasIgnoradas', 'colunasLidas', 'importados', 'alterados');
        $this->etapa = 'escolher';
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.importar-projetos');
    }
}
