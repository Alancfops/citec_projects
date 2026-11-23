<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Foto do Hub de Aplicativos: a logo (uma por projeto) ou um print da galeria. Fica fora da pasta pública e
// é entregue por rota: a da API (só com o projeto no Hub) e a do gerenciador (fotos-hub.show).
class FotoHub extends Model
{
    // Disco "local": storage/app/private, sem storage:link no servidor.
    public const DISCO = 'local';

    public const EXTENSOES = ['png', 'jpg', 'jpeg', 'webp'];

    public const MAXIMO_KB = 5 * 1024;

    public const MAXIMO_GALERIA = 10;

    protected $table = 'fotos_hub';

    // Nada por atribuição em massa: as fotos só nascem pelos métodos do Projeto.
    protected $fillable = [];

    protected function casts(): array
    {
        return ['logo' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleted(fn (FotoHub $foto) => Storage::disk(self::DISCO)->delete($foto->caminho));
    }

    // Nome e conteúdo conferidos (extensions + mimes): um .png que não é imagem é recusado.
    public static function regrasArquivo(): array
    {
        $extensoes = implode(',', self::EXTENSOES);

        return ['required', 'file', 'max:'.self::MAXIMO_KB, "extensions:{$extensoes}", "mimes:{$extensoes}"];
    }

    public static function mensagens(string $campo): array
    {
        return [
            "{$campo}.max" => 'A imagem pode ter no máximo '.(self::MAXIMO_KB / 1024).' MB.',
            "{$campo}.*" => 'Envie uma imagem (.png, .jpg, .jpeg, .webp).',
        ];
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    // Foto nova (ainda não gravada) com o arquivo já no disco; quem chama grava ou apaga o arquivo.
    public static function guardar(Projeto $projeto, UploadedFile $arquivo, bool $logo): self
    {
        $foto = new self;
        $foto->projeto_id = $projeto->id;
        $foto->logo = $logo;
        $foto->tamanho = $arquivo->getSize();
        $foto->caminho = $arquivo->store("fotos-hub/{$projeto->id}", self::DISCO);

        return $foto;
    }
}
