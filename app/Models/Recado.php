<?php

namespace App\Models;

use App\Support\PreviaAcessos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Recado nas observações do projeto. Equipe (o perfil) e autor (o nome) vêm da conta que escreveu e ficam
// gravados como texto; o recado sem conta (os antigos e os da planilha) é da "Equipe CITEC". Recado não é
// editado; quem escreveu remove o seu, e a CITEC remove qualquer um.
class Recado extends Model
{
    public const MAXIMO = 2000;

    public const EQUIPE_PADRAO = 'CITEC';

    public const AUTOR_PADRAO = 'Equipe CITEC';

    protected $table = 'recados';

    protected $fillable = ['texto', 'equipe', 'autor'];

    public static function regras(): array
    {
        return ['required', 'string', 'max:'.self::MAXIMO];
    }

    public static function mensagens(string $campo): array
    {
        return [
            "{$campo}.required" => 'não pode ficar em branco',
            "{$campo}.max" => 'é muito longo (máximo de '.self::MAXIMO.' caracteres)',
            "{$campo}.*" => 'não é válido',
        ];
    }

    public function podeSerRemovidoPor(Usuario $usuario): bool
    {
        return $usuario->ehCitec() || ($this->usuario_id !== null && $this->usuario_id === $usuario->id);
    }

    // Cor da etiqueta: a do perfil com esse nome (a equipe fica gravada como o nome do perfil). Visitante,
    // Personalizado e perfil que não existe mais ficam em cinza.
    public function cor(): string
    {
        return collect(PreviaAcessos::perfis())->firstWhere('nome', $this->equipe)['cor'] ?? 'cinza';
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }
}
