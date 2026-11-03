<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Recado nas observações do projeto. Sem login, todo recado é da "Equipe CITEC"; quando houver usuários,
// equipe e autor vêm da conta. Recado não é editado; quem escreveu remove o seu, e a CITEC remove qualquer um.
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

    // Pelo nome do autor enquanto não há contas; com login, comparar o usuário dono do recado.
    public function podeSerRemovidoPor(string $equipe, string $autor): bool
    {
        return $equipe === self::EQUIPE_PADRAO || $autor === $this->autor;
    }

    public function projeto(): BelongsTo
    {
        return $this->belongsTo(Projeto::class);
    }
}
