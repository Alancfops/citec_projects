<?php

namespace Tests\Feature;

use App\Models\Quadro;
use App\Support\NumerosDoPainel;
use Tests\TestCase;

// Os números do Painel de dados sem passar pela tela: a primeira versão vai sem o registro de software.
class NumerosDoPainelTest extends TestCase
{
    public function test_numeros_nao_tem_o_bloco_do_registro(): void
    {
        $quadros = Quadro::orderBy('semestre')
            ->withCount(['projetos', 'projetos as concluidos_count' => fn ($projetos) => $projetos->where('projetos.status', 'concluido')])
            ->get();

        $numeros = (new NumerosDoPainel(null, $quadros))->todos();

        $this->assertArrayNotHasKey('registro', $numeros);
        $this->assertSame(['total', 'semestres', 'status', 'concluidos', 'percentualConcluidos', 'areas', 'finalidades',
            'porSemestre', 'taxaConclusao', 'semestreForaDaTaxa'], array_keys($numeros));
        $this->assertSame(5, $numeros['concluidos']);
    }
}
