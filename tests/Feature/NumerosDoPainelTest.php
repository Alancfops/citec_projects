<?php

namespace Tests\Feature;

use App\Models\Quadro;
use App\Support\NumerosDoPainel;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// Os números do Painel de dados sem passar pela tela: a primeira versão vai sem o registro de software.
class NumerosDoPainelTest extends TestCase
{
    private function quadros()
    {
        return Quadro::orderBy('semestre')
            ->withCount(['projetos', 'projetos as concluidos_count' => fn ($projetos) => $projetos->where('projetos.status', 'concluido')])
            ->get();
    }

    public function test_numeros_nao_tem_o_bloco_do_registro(): void
    {
        $numeros = (new NumerosDoPainel(null, $this->quadros()))->todos();

        $this->assertArrayNotHasKey('registro', $numeros);
        $this->assertSame(['total', 'semestres', 'status', 'concluidos', 'percentualConcluidos', 'areas', 'finalidades',
            'porSemestre', 'taxaConclusao', 'semestreForaDaTaxa', 'notaTaxa'], array_keys($numeros));
        $this->assertSame(5, $numeros['concluidos']);
    }

    public function test_nota_da_taxa_no_segundo_semestre_vai_ate_31_12(): void
    {
        $this->assertSame('O 2026.2 ainda está em andamento e entra no gráfico quando acabar, em 31/12.',
            (new NumerosDoPainel(null, $this->quadros()))->todos()['notaTaxa']);
    }

    public function test_nota_da_taxa_no_primeiro_semestre_vai_ate_30_06(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 10, 10));

        $numeros = (new NumerosDoPainel(null, $this->quadros()))->todos();

        $this->assertSame('2026.1', $numeros['semestreForaDaTaxa']);
        $this->assertSame('O 2026.1 ainda está em andamento e entra no gráfico quando acabar, em 30/06.', $numeros['notaTaxa']);
    }

    public function test_sem_vigente_no_grafico_nao_tem_nota(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 2, 1, 10));

        $this->assertNull((new NumerosDoPainel(null, $this->quadros()))->todos()['notaTaxa']);
    }

    public function test_do_filtro_escolhe_o_quadro_pelo_id_e_ignora_o_resto(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');

        $this->assertSame($quadro->id, NumerosDoPainel::doFiltro((string) $quadro->id)->quadro?->id);
        $this->assertSame(4, NumerosDoPainel::doFiltro((string) $quadro->id)->todos()['total']);
        $this->assertSame($quadro->id, NumerosDoPainel::doFiltro($quadro->id)->quadro?->id);
        $this->assertNull(NumerosDoPainel::doFiltro('999999')->quadro);
        $this->assertNull(NumerosDoPainel::doFiltro(['1'])->quadro);
        $this->assertNull(NumerosDoPainel::doFiltro(null)->quadro);
        $this->assertSame(16, NumerosDoPainel::doFiltro('abc')->todos()['total']);
    }
}
