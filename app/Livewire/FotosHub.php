<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnvioComPermissao;
use App\Models\FotoHub;
use App\Models\Projeto;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

// Fotos do Hub de Aplicativos na janela do projeto: a logo (trocar substitui) e os prints da galeria
// (vários de uma vez, até o limite). Mostra também o que falta para o projeto aparecer no Hub.
class FotosHub extends Component
{
    use EnvioComPermissao;

    #[Locked]
    public Projeto $projeto;

    /** @var array<TemporaryUploadedFile> Prints novos: entram na galeria assim que terminam de enviar. */
    public $fotos = [];

    /** @var TemporaryUploadedFile|null Logo nova: substitui a atual assim que termina de enviar. */
    public $logo = null;

    protected function permissaoDoEnvio(): string
    {
        return 'fotos_hub';
    }

    // Tudo ou nada: com um arquivo recusado ou sem espaço para todos, nenhum entra.
    public function updatedFotos(): void
    {
        $this->authorize('fotos_hub');
        $this->fotos = array_values((array) $this->fotos);

        try {
            $this->validate(['fotos' => ['array'], 'fotos.*' => FotoHub::regrasArquivo()], FotoHub::mensagens('fotos.*'));
            $restantes = $this->restantes();
            if (count($this->fotos) > $restantes) {
                throw ValidationException::withMessages(['fotos' => $this->mensagemDoLimite($restantes)]);
            }
            foreach ($this->fotos as $foto) {
                $this->projeto->enviarFotoHub($foto);
            }
        } catch (\DomainException) {
            // Outra aba encheu a galeria no meio do envio: as que couberam ficam.
            $this->descartarFotos();
            throw ValidationException::withMessages(['fotos' => $this->mensagemDoLimite(0)]);
        } finally {
            $this->descartarFotos();
        }
    }

    public function updatedLogo(): void
    {
        $this->authorize('fotos_hub');

        try {
            $this->validate(['logo' => FotoHub::regrasArquivo()], FotoHub::mensagens('logo'));
            $this->projeto->trocarLogoHub($this->logo);
        } finally {
            $this->descartar($this->logo);
            $this->logo = null;
        }
    }

    public function remover(int $id): void
    {
        $this->authorize('fotos_hub');
        $this->projeto->fotosHub()->whereKey($id)->first()?->delete(); // só fotos deste projeto
    }

    private function restantes(): int
    {
        return max(0, FotoHub::MAXIMO_GALERIA - $this->projeto->galeriaHub()->count());
    }

    private function mensagemDoLimite(int $restantes): string
    {
        $cabem = match ($restantes) {
            0 => 'não cabe mais nenhuma',
            1 => 'cabe só mais 1',
            default => "cabem só mais {$restantes}",
        };

        return 'A galeria aceita até '.FotoHub::MAXIMO_GALERIA." fotos: {$cabem}.";
    }

    // Apaga os envios temporários do Livewire (os aceitos já foram copiados para o lugar deles).
    private function descartarFotos(): void
    {
        foreach ((array) $this->fotos as $foto) {
            $this->descartar($foto);
        }
        $this->fotos = [];
    }

    private function descartar(mixed $arquivo): void
    {
        if ($arquivo instanceof TemporaryUploadedFile) {
            $arquivo->delete();
        }
    }

    public function render(): View
    {
        $galeria = $this->projeto->galeriaHub()->get();

        return view('livewire.fotos-hub', [
            // "logoAtual", não "logo": a propriedade pública $logo (o envio) ganharia na view.
            'logoAtual' => $this->projeto->logoHub()->first(),
            'galeria' => $galeria,
            'restantes' => max(0, FotoHub::MAXIMO_GALERIA - $galeria->count()),
            // O mesmo que Projeto::scopeRegistrado: concluído e com o registro no INPI terminado.
            'registrado' => $this->projeto->status === 'concluido' && $this->projeto->registrado(),
            'noHub' => $this->projeto->estaNoHub(),
        ]);
    }
}
