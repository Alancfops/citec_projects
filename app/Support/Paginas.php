<?php

namespace App\Support;

class Paginas
{
    public const SALTO = '…';

    // Números de página da navegação: primeira, última e as vizinhas da atual, com '…' onde há salto.
    // Ex.: página 5 de 9 → [1, '…', 4, 5, 6, '…', 9].
    public static function visiveis(int $atual, int $ultima): array
    {
        $paginas = array_unique(array_filter(
            [1, $atual - 1, $atual, $atual + 1, $ultima],
            fn (int $pagina) => $pagina >= 1 && $pagina <= $ultima,
        ));
        sort($paginas);

        $serie = [];
        foreach ($paginas as $pagina) {
            if ($serie !== [] && $pagina > end($serie) + 1) {
                $serie[] = self::SALTO;
            }
            $serie[] = $pagina;
        }

        return $serie;
    }
}
