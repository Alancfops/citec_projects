<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Coluna array de texto do Postgres (ex.: varchar[]) <-> array PHP de strings.
 * O Postgres devolve o literal '{Ana,"João Lima","com \"aspas\""}'; aqui ele vira ['Ana', 'João Lima', ...].
 */
class ListaPostgres implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null || $value === '{}') {
            return [];
        }

        // Cada item é "entre aspas" (com \" e \\ escapados) ou um texto simples sem vírgula.
        preg_match_all('/"((?:[^"\\\\]|\\\\.)*)"|([^,]+)/u', substr($value, 1, -1), $itens, PREG_SET_ORDER);

        return array_map(
            fn (array $item) => array_key_exists(2, $item) ? $item[2] : preg_replace('/\\\\(.)/u', '$1', $item[1]),
            $itens,
        );
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        $itens = array_map(
            fn (string $item) => '"'.addcslashes($item, '"\\').'"',
            array_values((array) $value),
        );

        return '{'.implode(',', $itens).'}';
    }
}
