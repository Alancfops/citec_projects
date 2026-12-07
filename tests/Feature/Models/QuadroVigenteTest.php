<?php

namespace Tests\Feature\Models;

use App\Models\Quadro;
use Illuminate\Support\Carbon;
use Tests\TestCase;

// O semestre vigente vem da data da máquina, não do quadro mais recente: um semestre futuro criado
// antes da hora não vira o principal.
class QuadroVigenteTest extends TestCase
{
    public function test_vigente_e_o_semestre_da_data_mesmo_com_um_futuro_criado(): void
    {
        Quadro::create(['semestre' => '2027.1']);
        $this->travelTo(Carbon::create(2026, 10, 26));

        $this->assertSame('2026.2', Quadro::vigente()->semestre);
        $this->assertSame('2026.2', Quadro::vigenteOuCriar()->semestre);
        $this->assertFalse($this->quadroDoSemestre('2027.1')->ehVigente());
    }

    public function test_semestre_da_data_que_nao_existe_e_criado_ao_abrir(): void
    {
        $this->travelTo(Carbon::create(2027, 1, 5));

        $this->assertNull(Quadro::vigente());
        $this->assertSame('2027.1', Quadro::vigenteOuCriar()->semestre);
        Quadro::vigenteOuCriar();
        $this->assertSame(1, Quadro::where('semestre', '2027.1')->count());
    }

    public function test_virada_em_julho(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 30));
        $this->assertSame('2026.1', Quadro::vigenteOuCriar()->semestre);

        $this->travelTo(Carbon::create(2026, 7, 1));
        $this->assertSame('2026.2', Quadro::vigenteOuCriar()->semestre);
    }

    public function test_proximo_sugerido_segue_o_mais_recente_existente(): void
    {
        Quadro::create(['semestre' => '2027.1']);
        $this->assertSame('2027.2', Quadro::proximoSemestreSugerido());
    }

    public function test_raiz_abre_o_vigente_da_data_e_nao_o_futuro(): void
    {
        Quadro::create(['semestre' => '2027.1']);
        $this->travelTo(Carbon::create(2026, 10, 26));

        $this->assertSeletor($this->get(route('raiz'))->assertOk()->getContent(), 'h1', 1, 'Semestre 2026.2');
        $this->assertSeletor($this->get(route('registro'))->assertOk()->getContent(), 'a[data-dica="Semestre 2026.2 (vigente)"]', 1);
    }

    // O semestre vira pela hora de Maceió, não pela de Greenwich (3 horas antes).
    public function test_virada_pela_hora_de_maceio(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 30, 22, 0, 0, 'America/Maceio'));
        $this->assertSame('2026.1', Quadro::vigenteOuCriar()->semestre);
    }

    public function test_semestre_futuro_avisa_que_ainda_nao_comecou(): void
    {
        $futuro = Quadro::create(['semestre' => '2027.1']);
        foreach ([route('quadros.show', $futuro), route('quadros.registro', $futuro)] as $endereco) {
            $html = $this->get($endereco)->assertOk()->getContent();
            $this->assertStringContainsString('ainda não começou', $html);
            $this->assertStringContainsString('01/01/2027', $html);
            $this->assertStringNotContainsString('já passou', $html);
        }
        $this->assertStringContainsString('já passou', $this->get(route('quadros.show', $this->quadroDoSemestre('2026.1')))->getContent());
    }

    // Depois da virada, antes de alguém abrir a raiz: o quadro do semestre novo ainda não existe.
    public function test_quadro_antigo_aberto_antes_do_vigente_existir(): void
    {
        $this->travelTo(Carbon::create(2027, 1, 5));
        $html = $this->get(route('quadros.show', $this->quadroDoSemestre('2026.2')))->assertOk()->getContent();
        $this->assertStringContainsString('já passou', $html);
        $this->assertStringNotContainsString('Os projetos de  continuam', $html);
    }
}
