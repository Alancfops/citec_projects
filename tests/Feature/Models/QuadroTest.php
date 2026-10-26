<?php

namespace Tests\Feature\Models;

use App\Models\Projeto;
use App\Models\Quadro;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class QuadroTest extends TestCase
{
    private function valido(?string $semestre): bool
    {
        return Validator::make(['semestre' => $semestre], Quadro::regras(), Quadro::mensagens())->passes();
    }

    public function test_aceita_semestre_aaaa_1_e_aaaa_2(): void
    {
        $this->assertTrue($this->valido('2027.1'));
        $this->assertTrue($this->valido('2027.2'));
    }

    public function test_rejeita_formatos_invalidos(): void
    {
        foreach (['2027', '2027.3', '27.1', '2027-1', '', null, "2027.1\n"] as $semestre) {
            $this->assertFalse($this->valido($semestre), 'deveria rejeitar '.var_export($semestre, true));
        }
    }

    public function test_periodo_por_extenso_do_semestre(): void
    {
        $this->assertSame('Janeiro — Junho, 2027', (new Quadro(['semestre' => '2027.1']))->periodo());
        $this->assertSame('Julho — Dezembro, 2026', (new Quadro(['semestre' => '2026.2']))->periodo());
    }

    public function test_semestre_e_unico(): void
    {
        $validador = Validator::make(['semestre' => '2026.2'], Quadro::regras(), Quadro::mensagens());
        $this->assertTrue($validador->fails());
        $this->assertContains('já existe', $validador->errors()->get('semestre'));
    }

    public function test_recentes_primeiro_ordena_do_mais_novo_para_o_mais_antigo(): void
    {
        $this->assertSame(['2026.2', '2026.1'], Quadro::recentesPrimeiro()->pluck('semestre')->all());
    }

    public function test_vigente_e_o_quadro_do_semestre_da_data(): void
    {
        $this->assertSame('2026.2', Quadro::vigente()->semestre);
        $this->assertTrue(Quadro::vigente()->ehVigente());
        $this->assertFalse($this->quadroDoSemestre('2026.1')->ehVigente());
    }

    public function test_vigente_ou_criar_cria_o_quadro_do_semestre_atual_quando_nao_ha_nenhum(): void
    {
        $this->apagarTudo();
        $this->travelTo(Carbon::create(2026, 9, 24));

        $quadro = Quadro::vigenteOuCriar();
        $this->assertTrue($quadro->exists);
        $this->assertSame('2026.2', $quadro->semestre);
    }

    public function test_vigente_ou_criar_devolve_o_existente_quando_o_semestre_atual_ja_foi_criado(): void
    {
        $this->travelTo(Carbon::create(2026, 9, 24));
        $this->assertTrue($this->quadroDoSemestre('2026.2')->is(Quadro::vigenteOuCriar()));
        $this->assertSame(2, Quadro::count());
    }

    public function test_semestre_para_usa_1_para_jan_jun_e_2_para_jul_dez(): void
    {
        $this->assertSame('2026.1', Quadro::semestrePara(Carbon::create(2026, 6, 30)));
        $this->assertSame('2026.2', Quadro::semestrePara(Carbon::create(2026, 7, 1)));
    }

    public function test_proximo_semestre_vira_o_ano_no_2(): void
    {
        $this->assertSame('2026.2', (new Quadro(['semestre' => '2026.1']))->proximoSemestre());
        $this->assertSame('2027.1', (new Quadro(['semestre' => '2026.2']))->proximoSemestre());
    }

    public function test_proximo_semestre_sugerido_segue_o_mais_recente(): void
    {
        $this->assertSame('2027.1', Quadro::proximoSemestreSugerido());
    }

    public function test_proximo_semestre_sugerido_sem_quadros_e_o_da_data_atual(): void
    {
        $this->apagarTudo();
        $this->travelTo(Carbon::create(2026, 3, 1));
        $this->assertSame('2026.1', Quadro::proximoSemestreSugerido());
    }

    public function test_projetos_traz_so_os_projetos_do_quadro(): void
    {
        $nomes = $this->quadroDoSemestre('2026.1')->projetos->pluck('nome');
        $this->assertContains('AgilPlack', $nomes);
        $this->assertNotContains('Identifica foto', $nomes);
    }

    public function test_contagens_por_status_inclui_todos_os_status_mesmo_zerados(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');
        $contagens = $quadro->contagensPorStatus();
        $this->assertSame(Projeto::STATUS, array_keys($contagens));
        $this->assertSame(0, $contagens['em_andamento']);
        $this->assertSame($quadro->projetos()->count(), array_sum($contagens));
    }

    public function test_contagens_por_status_faz_uma_unica_contagem_agrupada_no_banco(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        DB::enableQueryLog();
        $contagens = $quadro->contagensPorStatus();
        $consultas = DB::getQueryLog();

        $this->assertCount(1, $consultas);
        $this->assertMatchesRegularExpression('/count\(\*\).*group by/i', $consultas[0]['query']);
        $this->assertSame(['nao_iniciado' => 5, 'em_andamento' => 4, 'concluido' => 2, 'nao_finalizado' => 1], $contagens);
    }

    public function test_banco_garante_semestre_unico_mesmo_sem_passar_pela_validacao(): void
    {
        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('quadros')->insert(['semestre' => '2026.2']);
    }

    public function test_banco_recusa_semestre_fora_do_formato(): void
    {
        $this->expectException(QueryException::class);
        DB::table('quadros')->insert(['semestre' => '2026.3']);
    }

    public function test_criar_proximo_cria_e_recusa_repetido(): void
    {
        $this->assertSame('2027.1', Quadro::criarProximo('2027.1')->semestre);
        $this->assertNull(Quadro::criarProximo('2027.1'), 'corrida: o índice único recusa o segundo');
        $this->assertSame(1, Quadro::where('semestre', '2027.1')->count());
    }

    public function test_quadro_com_projetos_nao_pode_ser_apagado(): void
    {
        $this->expectException(QueryException::class);
        Quadro::where('semestre', '2026.1')->delete();
    }

    public function test_to_string_e_o_semestre(): void
    {
        $this->assertSame('2026.2', (string) $this->quadroDoSemestre('2026.2'));
    }
}
