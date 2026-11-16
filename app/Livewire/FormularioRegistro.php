<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnvioComPermissao;
use App\Models\Anexo;
use App\Models\Projeto;
use App\Registro\CruzamentoAutores;
use App\Registro\LeitorFormulario;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

// Seção "Registro de software" na janela de um projeto concluído: escolher o .docx do formulário do NIT
// mostra a prévia (nada gravado); confirmar guarda os dados, completa os devs e anexa o arquivo.
class FormularioRegistro extends Component
{
    use EnvioComPermissao;

    // Ver o formulário guardado: quem abre o projeto. Enviar e confirmar: quem muda o registro.
    protected function permissaoDoEnvio(): string
    {
        return 'mudar_etapas_registro';
    }

    #[Locked]
    public Projeto $projeto;

    /** @var TemporaryUploadedFile|null Fica guardado entre a prévia e a confirmação. */
    public $arquivo = null;

    #[Locked]
    public string $etapa = 'ver'; // ver | previa

    // Prévia, só para mostrar: a confirmação lê o arquivo de novo.
    #[Locked]
    public array $previa = [];

    public function updatedArquivo(LeitorFormulario $leitor): void
    {
        $this->authorize('mudar_etapas_registro');
        try {
            $this->validate(
                ['arquivo' => ['required', 'file', 'max:'.Anexo::MAXIMO_KB, 'extensions:docx']],
                ['arquivo.max' => 'O arquivo pode ter no máximo '.(Anexo::MAXIMO_KB / 1024).' MB.', 'arquivo.*' => 'Envie o formulário em Word (.docx).'],
            );
        } catch (ValidationException $erro) {
            $this->descartarArquivo();
            throw $erro;
        }

        $lido = $leitor->ler($this->arquivo->getRealPath());
        $cruzamento = (new CruzamentoAutores)->cruzar($this->projeto->devs_responsaveis, $lido->autores);
        $antes = array_flip($cruzamento['trocas']); // nome completo => nome no quadro
        $atual = $this->projeto->registroSoftware()->with('anexo')->first()?->anexo;

        $this->previa = [
            'erroGeral' => $lido->erroGeral,
            'dados' => $lido->dados,
            'autores' => array_map(fn ($autor) => [...$autor, 'antes' => $autor['dev'] ? ($antes[$autor['nome']] ?? null) : null], $cruzamento['autores']),
            'avisos' => [...$lido->avisos, ...$cruzamento['avisos']],
            'substitui' => $atual ? "{$atual->nome}, enviado em {$atual->updated_at->format('d/m/Y')}" : null,
        ];
        $this->etapa = 'previa';
    }

    public function confirmar(LeitorFormulario $leitor): void
    {
        $this->authorize('mudar_etapas_registro');
        $projeto = Projeto::find($this->projeto->id);
        if ($this->etapa !== 'previa' || ! $this->arquivo instanceof TemporaryUploadedFile || $projeto?->status !== 'concluido') {
            $this->cancelar();

            return;
        }

        $lido = $leitor->ler($this->arquivo->getRealPath());
        if ($lido->erroGeral === null) {
            $projeto->aplicarFormularioRegistro($lido, $this->arquivo);
            $this->projeto = $projeto;
            $this->dispatch('formulario-registro-enviado');
        }
        $this->cancelar();
    }

    public function cancelar(): void
    {
        $this->descartarArquivo();
        $this->reset('previa');
        $this->etapa = 'ver';
    }

    private function descartarArquivo(): void
    {
        if ($this->arquivo instanceof TemporaryUploadedFile) {
            $this->arquivo->delete();
        }
        $this->arquivo = null;
    }

    public function render(): View
    {
        return view('livewire.formulario-registro', ['registro' => $this->projeto->registroSoftware()->first()]);
    }
}
