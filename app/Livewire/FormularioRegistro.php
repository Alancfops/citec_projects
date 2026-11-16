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

    // Só o id, e não o modelo: se o projeto for excluído com a prévia aberta, o modelo travado daria a
    // janela de erro 404 do Livewire; assim a seção avisa.
    #[Locked]
    public int $projetoId;

    private ?Projeto $projetoCarregado = null;

    /** @var TemporaryUploadedFile|null Fica guardado entre a prévia e a confirmação. */
    public $arquivo = null;

    #[Locked]
    public string $etapa = 'ver'; // ver | previa

    // Prévia, só para mostrar: a confirmação lê o arquivo de novo.
    #[Locked]
    public array $previa = [];

    public function mount(Projeto $projeto): void
    {
        $this->projetoId = $projeto->id;
        $this->projetoCarregado = $projeto;
    }

    // O projeto lido do banco nesta requisição; null se foi excluído.
    private function projeto(): ?Projeto
    {
        return $this->projetoCarregado ??= Projeto::find($this->projetoId);
    }

    // Outro arquivo escolhido: o envio temporário anterior sai na hora, sem esperar a limpeza de 24 h.
    public function updatingArquivo(): void
    {
        $this->descartarArquivo();
    }

    public function updatedArquivo(LeitorFormulario $leitor): void
    {
        $this->authorize('mudar_etapas_registro');
        $projeto = $this->projeto();
        if ($projeto === null) {
            $this->cancelar();

            return;
        }

        try {
            $this->validate(
                ['arquivo' => Anexo::regrasArquivo(['docx'])],
                ['arquivo.max' => 'O arquivo pode ter no máximo '.(Anexo::MAXIMO_KB / 1024).' MB.', 'arquivo.*' => 'Envie o formulário em Word (.docx).'],
            );
        } catch (ValidationException $erro) {
            $this->descartarArquivo();
            throw $erro;
        }

        $lido = $leitor->ler($this->arquivo->getRealPath());
        $cruzamento = (new CruzamentoAutores)->cruzar($projeto->devs_responsaveis, $lido->autores);
        $antes = array_flip($cruzamento['trocas']); // nome completo => nome no quadro
        $atual = $projeto->registroSoftware()->with('anexo')->first()?->anexo;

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
        $projeto = $this->projeto();
        if ($this->etapa !== 'previa' || ! $this->arquivo instanceof TemporaryUploadedFile || $projeto?->status !== 'concluido') {
            $this->cancelar();

            return;
        }

        $lido = $leitor->ler($this->arquivo->getRealPath());
        if ($lido->erroGeral === null) {
            if ($projeto->aplicarFormularioRegistro($lido, $this->arquivo)) {
                $this->dispatch('formulario-registro-enviado');
            } else {
                $this->projetoCarregado = null; // mudou no meio do caminho: a seção lê o projeto de novo
            }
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
        $projeto = $this->projeto();

        return view('livewire.formulario-registro', ['projeto' => $projeto, 'registro' => $projeto?->registroSoftware()->first()]);
    }
}
