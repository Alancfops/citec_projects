<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnvioComPermissao;
use App\Models\Anexo;
use App\Models\Projeto;
use App\Models\RegistroSoftware;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

// Anexos na janela do projeto: escolher um arquivo já anexa; link por um formulário curto. Cada anexo
// pode ser substituído (arquivo por arquivo, link por link) ou removido.
class AnexosProjeto extends Component
{
    use EnvioComPermissao;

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

    // Arquivo sendo apelidado (só muda pelo servidor, que confere se é deste projeto).
    #[Locked]
    public ?int $apelidando = null;

    public string $apelido = '';

    public string $nome = '';

    protected function permissaoDoEnvio(): string
    {
        return 'anexos';
    }

    public function updatedArquivo(): void
    {
        $this->authorize('anexos');
        $this->validarEnvio('arquivo');

        $this->projeto->anexarArquivo($this->arquivo);
        $this->descartarEnvio('arquivo');
    }

    public function abrirLink(): void
    {
        $this->authorize('anexos');
        $this->cancelar();
        $this->formularioLink = true;
    }

    // Arquivo: mostra o campo para escolher o novo. Link: abre o formulário já preenchido.
    public function substituir(int $id): void
    {
        $this->authorize('anexos');
        $anexo = $this->anexo($id);
        if (! $anexo) {
            return;
        }
        $this->autorizarSeForCertificado($anexo);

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
        $this->authorize('anexos');
        $anexo = $this->anexo($this->substituindo);
        if (! $anexo?->ehArquivo()) {
            $this->descartarEnvio('substituto');

            return;
        }
        $ehCertificado = $this->autorizarSeForCertificado($anexo);

        $this->validarEnvio('substituto');

        $anexo->substituirArquivo($this->substituto);
        $this->descartarEnvio('substituto');
        $this->substituindo = null;
        if ($ehCertificado) {
            $this->dispatch('registro-alterado'); // a linha Registro da janela mostra o nome novo
        }
    }

    public function salvarLink(): void
    {
        $this->authorize('anexos');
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

    // Abre o balão do apelido já com o atual (só arquivo: o link muda o nome pelo "Substituir").
    public function apelidar(int $id): void
    {
        $this->authorize('anexos');
        $anexo = $this->anexo($id);
        if (! $anexo?->ehArquivo()) {
            return;
        }
        $this->autorizarSeForCertificado($anexo);

        $this->cancelar();
        $this->apelidando = $anexo->id;
        $this->apelido = (string) $anexo->apelido;
    }

    public function salvarApelido(): void
    {
        $this->authorize('anexos');
        $anexo = $this->anexo($this->apelidando);
        if (! $anexo?->ehArquivo()) {
            $this->cancelar();

            return;
        }
        $this->autorizarSeForCertificado($anexo);

        $this->apelido = trim($this->apelido);
        $this->validate(['apelido' => Anexo::regrasApelido()], Anexo::mensagens('arquivo'));
        $anexo->apelidar($this->apelido);
        $this->cancelar();
    }

    public function remover(int $id): void
    {
        $this->authorize('anexos');
        $anexo = $this->anexo($id);
        if (! $anexo) {
            return;
        }
        $eraCertificado = $this->autorizarSeForCertificado($anexo);
        $anexo->delete();
        if ($eraCertificado) {
            $this->dispatch('registro-alterado'); // a linha Registro da janela volta a "Enviar certificado"
        }
        if ($this->substituindo === $id) {
            $this->cancelar();
        }
    }

    public function cancelar(): void
    {
        $this->reset('url', 'nome', 'formularioLink', 'substituindo', 'apelidando', 'apelido');
        $this->resetValidation();
    }

    // O certificado de registro do INPI só muda com a permissão do registro, não basta a de anexos.
    // Devolve se o anexo é o certificado (para avisar a linha Registro depois da mudança).
    private function autorizarSeForCertificado(Anexo $anexo): bool
    {
        if (! $anexo->ehCertificadoRegistro()) {
            return false;
        }
        $this->authorize(Anexo::PERMISSAO_CERTIFICADO);

        return true;
    }

    // Só anexos deste projeto.
    private function anexo(?int $id): ?Anexo
    {
        return $id ? $this->visiveis()->whereKey($id)->first() : null;
    }

    // Anexos deste projeto que a conta pode ver: sem a permissão, o formulário de registro (dados
    // pessoais dos autores) fica de fora da lista e das ações.
    private function visiveis(): HasMany
    {
        $consulta = $this->projeto->anexos();
        if (Gate::denies(Anexo::PERMISSAO_FORMULARIO)) {
            $consulta->whereNotIn('id', RegistroSoftware::whereNotNull('anexo_id')->select('anexo_id'));
        }

        return $consulta;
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

    // O formulário de registro confirmado ou o certificado do INPI entra (ou é trocado) nos anexos: a lista
    // é desenhada de novo.
    #[On('formulario-registro-enviado')]
    #[On('certificado-registro-enviado')]
    public function atualizar(): void {}

    public function render(): View
    {
        return view('livewire.anexos-projeto', [
            'anexos' => $this->visiveis()->get(),
            'formularioRegistro' => $this->projeto->registroSoftware()->value('anexo_id'),
            // O certificado ganha etiqueta; Substituir/Remover/apelido dele só para quem muda o registro.
            'certificado' => $this->projeto->certificado_anexo_id,
            'mexeNoCertificado' => Gate::allows(Anexo::PERMISSAO_CERTIFICADO),
        ]);
    }
}
