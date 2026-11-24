<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Anexo de um projeto: um arquivo (PDF ou documento, guardado fora da pasta pública e entregue pela
// rota anexos.show) ou um link. Substituir troca o arquivo/endereço e descarta o antigo, sem histórico.
class Anexo extends Model
{
    public const EXTENSOES = ['pdf', 'doc', 'docx', 'odt'];

    public const MAXIMO_KB = 20 * 1024;

    // Disco "local": storage/app/private, fora do alcance direto do navegador.
    public const DISCO = 'local';

    protected $table = 'anexos';

    // Nada por atribuição em massa: anexos só nascem e mudam pelos métodos abaixo e do Projeto.
    protected $fillable = [];

    protected static function booted(): void
    {
        static::deleted(fn (Anexo $anexo) => $anexo->apagarArquivo());
    }

    // Nome e conteúdo conferidos (extensions + mimes). O formulário de registro usa só ['docx'].
    public static function regrasArquivo(array $extensoes = self::EXTENSOES): array
    {
        return ['required', 'file', 'max:'.self::MAXIMO_KB, 'extensions:'.implode(',', $extensoes), 'mimes:'.implode(',', $extensoes)];
    }

    // Só http/https: o endereço vira um link clicável (nada de javascript:).
    public static function regrasLink(): array
    {
        return [
            'url' => ['required', 'string', 'max:2000', 'url:http,https'],
            'nome' => ['nullable', 'string', 'max:255'],
        ];
    }

    public const MAXIMO_APELIDO = 255;

    public static function regrasApelido(): array
    {
        return ['nullable', 'string', 'max:'.self::MAXIMO_APELIDO];
    }

    public static function mensagens(string $campoArquivo): array
    {
        return [
            "{$campoArquivo}.max" => 'O arquivo pode ter no máximo '.(self::MAXIMO_KB / 1024).' MB.',
            "{$campoArquivo}.*" => 'Envie um PDF ou documento (.pdf, .doc, .docx, .odt).',
            'url.required' => 'Informe o endereço do link.',
            'url.*' => 'Informe um endereço completo, começando com http:// ou https://.',
            'nome.max' => 'O nome pode ter no máximo 255 caracteres.',
            'apelido.max' => 'O apelido pode ter no máximo '.self::MAXIMO_APELIDO.' caracteres.',
        ];
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }

    // Preenche um anexo novo ou o substituído com o arquivo enviado (chamado pelo Projeto e pela substituição).
    public function guardarArquivo(UploadedFile $arquivo): void
    {
        $this->tipo = 'arquivo';
        $this->nome = $arquivo->getClientOriginalName();
        $this->tamanho = $arquivo->getSize();
        $this->caminho = $arquivo->store("anexos/{$this->projeto_id}", self::DISCO);
        $this->url = null;
    }

    public function definirLink(string $url, ?string $nome): void
    {
        $this->tipo = 'link';
        $this->url = trim($url);
        $this->nome = filled($nome) ? trim($nome) : null;
    }

    // Nome curto do arquivo na lista; vazio volta a mostrar o nome do arquivo. Substituir o arquivo mantém.
    public function apelidar(?string $apelido): void
    {
        if (! $this->ehArquivo()) {
            throw new \InvalidArgumentException('Só arquivo tem apelido; o link já tem nome.');
        }

        $this->apelido = filled($apelido) ? trim($apelido) : null;
        $this->save();
    }

    // O arquivo novo é gravado antes; o antigo só sai depois que o registro foi salvo.
    public function substituirArquivo(UploadedFile $arquivo): void
    {
        if (! $this->ehArquivo()) {
            throw new \InvalidArgumentException('Só um arquivo pode ser substituído por outro arquivo.');
        }

        $antigo = $this->caminho;
        $this->guardarArquivo($arquivo);
        try {
            $this->save();
        } catch (\Throwable $erro) {
            Storage::disk(self::DISCO)->delete($this->caminho); // não deixa o novo solto no disco
            throw $erro;
        }
        Storage::disk(self::DISCO)->delete($antigo);
    }

    public function substituirLink(string $url, ?string $nome): void
    {
        if (! $this->ehLink()) {
            throw new \InvalidArgumentException('Só um link pode ser substituído por outro link.');
        }

        $this->definirLink($url, $nome);
        $this->save();
    }

    private function apagarArquivo(): void
    {
        if ($this->caminho) {
            Storage::disk(self::DISCO)->delete($this->caminho);
        }
    }

    // --- Quem vê ---

    // O formulário de registro confirmado traz CPF, endereço e telefone dos autores (LGPD): só quem muda o
    // registro (CITEC e Equipe de registro) abre o arquivo. Os outros anexos, quem vê o projeto.
    public const PERMISSAO_FORMULARIO = 'mudar_etapas_registro';

    public function ehFormularioRegistro(): bool
    {
        return RegistroSoftware::where('anexo_id', $this->id)->exists();
    }

    // O certificado de registro do INPI: enviar, trocar, apelidar e remover só com mudar_etapas_registro.
    public const PERMISSAO_CERTIFICADO = 'mudar_etapas_registro';

    public function ehCertificadoRegistro(): bool
    {
        return Projeto::where('certificado_anexo_id', $this->id)->exists();
    }

    public function podeSerAbertoPor(Usuario $usuario): bool
    {
        return ($usuario->pode(self::PERMISSAO_FORMULARIO) || ! $this->ehFormularioRegistro())
            && $this->projeto->visivelPara($usuario);
    }

    // --- Exibição ---

    public function ehArquivo(): bool
    {
        return $this->tipo === 'arquivo';
    }

    public function ehLink(): bool
    {
        return $this->tipo === 'link';
    }

    // Arquivo: o apelido ou o nome do arquivo. Link: o nome ou o endereço.
    public function rotulo(): string
    {
        return $this->apelido ?? $this->nome ?? (string) $this->url;
    }

    // Extensão em maiúsculas para o selo do arquivo (PDF, DOCX…); "Link" para links.
    public function rotuloTipo(): string
    {
        return $this->ehLink() ? 'Link' : (mb_strtoupper(pathinfo((string) $this->nome, PATHINFO_EXTENSION)) ?: 'Arquivo');
    }

    public function tamanhoLegivel(): string
    {
        $bytes = (int) $this->tamanho;

        return match (true) {
            $bytes < 1024 => "{$bytes} B",
            $bytes < 1024 * 1024 => round($bytes / 1024).' KB',
            default => str_replace('.', ',', (string) round($bytes / 1024 / 1024, 1)).' MB',
        };
    }
}
