<?php

namespace Tests\Feature;

use App\Livewire\FormularioProjeto;
use App\Livewire\QuadroProjetos;
use App\Models\Projeto;
use App\Planilhas\ImportadorProjetos;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

// PSIC é uma finalidade da lista (antes entrava como "Outro" com o texto "Psic").
class FinalidadePsicTest extends TestCase
{
    private const MIGRACAO = 'migrations/2026_12_16_150000_converte_outro_psic_em_finalidade_psic.php';

    public function test_psic_e_finalidade_da_lista_com_rotulo_psic(): void
    {
        $this->assertContains('psic', Projeto::FINALIDADES);
        $this->assertSame('PSIC', Projeto::ROTULOS_FINALIDADE['psic']);
        $this->assertSame('PSIC', (new Projeto(['finalidade' => 'psic']))->rotuloFinalidade());
    }

    public function test_formulario_salva_projeto_com_finalidade_psic(): void
    {
        Livewire::test(FormularioProjeto::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('nome', 'App da Psicologia')->set('finalidade', 'psic')
            ->call('salvar')->assertHasNoErrors();

        $projeto = Projeto::where('nome', 'App da Psicologia')->sole();
        $this->assertSame(['psic', null], [$projeto->finalidade, $projeto->finalidade_outro]);
    }

    public function test_importacao_reconhece_psic_em_qualquer_caixa(): void
    {
        $resultado = (new ImportadorProjetos)->analisar($this->quadroDoSemestre('2026.2'),
            [['Título', 'Finalidade'], ['A', 'Psic'], ['B', ' PSIC '], ['C', 'psic'], ['D', 'Psicologia']]);

        $this->assertSame([], $resultado->erros);
        $this->assertSame([['psic', null], ['psic', null], ['psic', null], ['outro', 'Psicologia']],
            array_map(fn ($novo) => [$novo['atributos']['finalidade'], $novo['atributos']['finalidade_outro']], $resultado->novos));
    }

    public function test_filtro_do_quadro_por_psic(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $quadro->projetos()->create(['nome' => 'App da Psicologia', 'finalidade' => 'psic']);

        Livewire::test(QuadroProjetos::class)
            ->set('finalidades', ['psic'])
            ->assertSet('finalidade', 'psic')
            ->assertSee('App da Psicologia')
            ->assertDontSee('Biomedcells 2.0');
    }

    public function test_exportacao_descreve_o_filtro_psic(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $csv = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', 'finalidade' => 'psic']))->streamedContent();

        $this->assertStringContainsString('Finalidade: PSIC', $csv);
    }

    public function test_migracao_converte_outro_psic_e_volta(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $migracao = require database_path(self::MIGRACAO);
        $migracao->down();
        $ids = collect(['Psic', ' PSIC ', 'psic', 'Psícologia', 'Psicologia'])
            ->mapWithKeys(fn ($texto, $i) => [$texto => $quadro->projetos()->create(['nome' => "P{$i}", 'finalidade' => 'outro', 'finalidade_outro' => $texto])->id]);

        $migracao->up();

        $valores = fn () => $ids->map(fn ($id) => array_values((array) DB::table('projetos')->where('id', $id)->first(['finalidade', 'finalidade_outro'])))->all();
        $this->assertSame([
            'Psic' => ['psic', null], ' PSIC ' => ['psic', null], 'psic' => ['psic', null],
            'Psícologia' => ['outro', 'Psícologia'], 'Psicologia' => ['outro', 'Psicologia'],
        ], $valores());

        $migracao->down();

        $this->assertSame([
            'Psic' => ['outro', 'PSIC'], ' PSIC ' => ['outro', 'PSIC'], 'psic' => ['outro', 'PSIC'],
            'Psícologia' => ['outro', 'Psícologia'], 'Psicologia' => ['outro', 'Psicologia'],
        ], $valores());

        $migracao->up();
    }
}
