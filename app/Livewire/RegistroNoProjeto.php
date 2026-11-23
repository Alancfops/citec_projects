<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnvioComPermissao;
use App\Models\Anexo;
use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

// Linha "Registro de software" no cartão Etapas da janela do projeto: as fases do INPI só para leitura
// (mudam na área de Registro) e, na fase Registrado ou quando já existe, o certificado de registro.
// Enviar ou trocar o certificado exige mudar_etapas_registro; baixar, só ver o projeto (rota anexos.show).
class RegistroNoProjeto extends Component
{
    use EnvioComPermissao;

    #[Locked]
    public Projeto $projeto;

    /** @var TemporaryUploadedFile|null Certificado novo: guardado assim que termina de enviar. */
    public $arquivo = null;

    protected function permissaoDoEnvio(): string
    {
        return Anexo::PERMISSAO_CERTIFICADO;
    }

    public function updatedArquivo(): void
    {
        $this->authorize(Anexo::PERMISSAO_CERTIFICADO);
        if (! $this->mostraCertificado()) {
            $this->descartarEnvio(); // janela desatualizada: a fase saiu de Registrado em outra tela
            $this->addError('arquivo', 'O certificado só pode ser enviado na fase Registrado.');

            return;
        }

        try {
            $this->validate(['arquivo' => Anexo::regrasArquivo()], Anexo::mensagens('arquivo'));
        } catch (ValidationException $erro) {
            $this->descartarEnvio(); // recusado não fica preso no campo
            throw $erro;
        }

        $this->projeto->guardarCertificado($this->arquivo);
        $this->descartarEnvio();
        $this->dispatch('certificado-registro-enviado');
    }

    // A fase mudou na área de Registro com a janela aberta, ou a última etapa de desenvolvimento foi
    // concluída na própria janela (o registro começa): desenha de novo com a fase atual.
    #[On('registro-alterado')]
    #[On('etapas-alteradas')]
    public function atualizar(): void {}

    // Na fase Registrado; se a fase voltar, o certificado já enviado continua guardado e visível.
    private function mostraCertificado(): bool
    {
        return $this->projeto->faseRegistroAtual() === 'registrado' || $this->projeto->certificado_anexo_id !== null;
    }

    // Apaga o envio temporário do Livewire (o arquivo já foi copiado para o lugar dele) e limpa o campo.
    private function descartarEnvio(): void
    {
        if ($this->arquivo instanceof TemporaryUploadedFile) {
            $this->arquivo->delete();
        }
        $this->arquivo = null;
    }

    public function render(): View
    {
        return view('livewire.registro-no-projeto', [
            'fase' => $this->projeto->faseRegistroAtual(),
            'fases' => Projeto::ROTULOS_ETAPA_REGISTRO,
            'mostraCertificado' => $this->mostraCertificado(),
            'certificado' => $this->projeto->certificado()->first(),
            'podeEnviar' => Gate::allows(Anexo::PERMISSAO_CERTIFICADO),
            'veRegistro' => Gate::allows('ver_registro'),
        ]);
    }
}
