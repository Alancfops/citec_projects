<?php

namespace App\Livewire;

use App\Models\Anexo;
use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

// Anexos na janela do projeto: escolher um arquivo já anexa; link por um formulário curto. Cada anexo
// pode ser substituído (arquivo por arquivo, link por link) ou removido.
class AnexosProjeto extends Component
{
    use WithFileUploads;

    #[Locked]
    public Projeto $projeto;

    /** @var TemporaryUploadedFile|null Arquivo novo: anexado assim que termina de enviar. */
    public $arquivo = null;

    /** @var TemporaryUploadedFile|null Arquivo que entra no lugar do anexo em substituição. */
    public $substituto = null;

    // Anexo sendo substituído (só muda pelo servidor, que confere se é deste projeto).
    #[Locked]
    public ?int $substituindo = null;

    #[Locked]
    public bool $formularioLink = false;

    public string $url = '';

    public string $nome = '';

    public function updatedArquivo(): void
    {
        $this->validarEnvio('arquivo');

        $this->projeto->anexarArquivo($this->arquivo);
        $this->descartarEnvio('arquivo');
    }

    public function abrirLink(): void
    {
        $this->cancelar();
        $this->formularioLink = true;
    }

    // Arquivo: mostra o campo para escolher o novo. Link: abre o formulário já preenchido.
    public function substituir(int $id): void
    {
        $anexo = $this->anexo($id);
        if (! $anexo) {
            return;
        }

        $this->cancelar();
        $this->substituindo = $anexo->id;
        if ($anexo->ehLink()) {
            $this->url = (string) $anexo->url;
            $this->nome = (string) $anexo->nome;
            $this->formularioLink = true;
        }
    }

    public function updatedSubstituto(): void
    {
        $anexo = $this->anexo($this->substituindo);
        if (! $anexo?->ehArquivo()) {
            $this->descartarEnvio('substituto');

            return;
        }

        $this->validarEnvio('substituto');

        $anexo->substituirArquivo($this->substituto);
        $this->descartarEnvio('substituto');
        $this->substituindo = null;
    }

    public function salvarLink(): void
    {
        $this->url = trim($this->url);
        $this->validate(Anexo::regrasLink(), Anexo::mensagens('arquivo'));

        $anexo = $this->anexo($this->substituindo);
        if ($anexo?->ehLink()) {
            $anexo->substituirLink($this->url, $this->nome);
        } else {
            $this->projeto->anexarLink($this->url, $this->nome);
        }
        $this->cancelar();
    }

    public function remover(int $id): void
    {
        $this->anexo($id)?->delete();
        if ($this->substituindo === $id) {
            $this->cancelar();
        }
    }

    public function cancelar(): void
    {
        $this->reset('url', 'nome', 'formularioLink', 'substituindo');
        $this->resetValidation();
    }

    // Só anexos deste projeto.
    private function anexo(?int $id): ?Anexo
    {
        return $id ? $this->projeto->anexos()->whereKey($id)->first() : null;
    }

    // Envio recusado (tipo, tamanho) é descartado na hora, para não ficar preso no campo.
    private function validarEnvio(string $campo): void
    {
        try {
            $this->validate([$campo => Anexo::regrasArquivo()], Anexo::mensagens($campo));
        } catch (ValidationException $erro) {
            $this->descartarEnvio($campo);
            throw $erro;
        }
    }

    // Apaga o envio temporário do Livewire (o arquivo já foi copiado para o lugar dele) e limpa o campo.
    private function descartarEnvio(string $campo): void
    {
        if ($this->{$campo} instanceof TemporaryUploadedFile) {
            $this->{$campo}->delete();
        }
        $this->{$campo} = null;
    }

    // O formulário de registro confirmado entra (ou é trocado) nos anexos: a lista é desenhada de novo.
    #[On('formulario-registro-enviado')]
    public function atualizar(): void {}

    public function render(): View
    {
        return view('livewire.anexos-projeto', [
            'anexos' => $this->projeto->anexos()->get(),
            'formularioRegistro' => $this->projeto->registroSoftware()->value('anexo_id'),
        ]);
    }
}
