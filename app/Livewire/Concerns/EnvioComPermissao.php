<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Renderless;
use Livewire\WithFileUploads;

// Envio de arquivo que confere a permissão antes de o Livewire liberar o endereço de envio: sem isso o
// arquivo já chegaria à pasta temporária e só depois seria recusado (no updated...).
trait EnvioComPermissao
{
    use WithFileUploads { _startUpload as private liberarEnvio; }

    abstract protected function permissaoDoEnvio(): string;

    #[Renderless]
    public function _startUpload($name, $fileInfo, $isMultiple)
    {
        $this->authorize($this->permissaoDoEnvio());
        $this->liberarEnvio($name, $fileInfo, $isMultiple);
    }
}
