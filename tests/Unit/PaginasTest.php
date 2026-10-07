<?php

namespace Tests\Unit;

use App\Support\Paginas;
use PHPUnit\Framework\TestCase;

class PaginasTest extends TestCase
{
    public function test_mostra_primeira_ultima_e_vizinhas_da_atual_com_saltos(): void
    {
        $this->assertSame([1], Paginas::visiveis(1, 1));
        $this->assertSame([1, 2, 3], Paginas::visiveis(2, 3));
        $this->assertSame([1, 2, '…', 9], Paginas::visiveis(1, 9));
        $this->assertSame([1, '…', 4, 5, 6, '…', 9], Paginas::visiveis(5, 9));
        $this->assertSame([1, 2, 3, 4, '…', 9], Paginas::visiveis(3, 9));
        $this->assertSame([1, '…', 8, 9], Paginas::visiveis(9, 9));
    }
}
