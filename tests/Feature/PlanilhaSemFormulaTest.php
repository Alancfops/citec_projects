<?php

namespace Tests\Feature;

use App\Livewire\ImportarProjetos;
use App\Planilhas\ColunasProjeto;
use App\Planilhas\ImportadorProjetos;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

// Proteção contra fórmula nas planilhas (auditoria de 16/12/2026). No Excel (.xlsx) o texto vai como célula de
// texto, sem apóstrofo (a célula de texto nunca vira fórmula); no CSV, o texto que começa com = + - @ tab ou
// \r ganha o apóstrofo na frente. Na importação, esse apóstrofo sai, para a ida e volta não duplicar projeto.
class PlanilhaSemFormulaTest extends TestCase
{
    private function exportar(string $formato): string
    {
        return $this->get(route('quadros.exportar', ['quadro' => $this->quadroDoSemestre('2026.2'), 'formato' => $formato]))->streamedContent();
    }

    private function xmlDaAba(string $xlsx): string
    {
        $arquivo = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($arquivo, $xlsx);
        $zip = new ZipArchive;
        $zip->open($arquivo);
        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $compartilhadas = (string) $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        unlink($arquivo);

        return $xml.$compartilhadas;
    }

    public function test_xlsx_grava_texto_que_parece_formula_como_texto_sem_apostrofo(): void
    {
        $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => '=HYPERLINK("http://x")', 'professor_cliente' => '-Teste']);

        $xml = $this->xmlDaAba($this->exportar('xlsx'));

        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringContainsString('=HYPERLINK', $xml);
        $this->assertStringNotContainsString("'=HYPERLINK", $xml);
        $this->assertStringNotContainsString("'-Teste", $xml);
    }

    public function test_csv_poe_o_apostrofo_tambem_antes_de_tab_e_retorno(): void
    {
        $this->assertSame("'\tx", ColunasProjeto::semFormula("\tx"));
        $this->assertSame("'\rx", ColunasProjeto::semFormula("\rx"));
        $this->assertSame("'-Teste", ColunasProjeto::semFormula('-Teste'));
        $this->assertSame('Teste', ColunasProjeto::semFormula('Teste'));

        $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => '-Teste']);
        $this->assertStringContainsString("'-Teste", $this->exportar('csv'));
    }

    public function test_leitura_tira_o_apostrofo_antes_de_simbolo_de_formula(): void
    {
        $importador = new ImportadorProjetos;
        $caminho = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($caminho, "Projeto;Curso\n'-Teste;'=x\n'Normal;'Outro\n");
        $linhas = $importador->lerArquivo($caminho, 'csv');
        unlink($caminho);

        $this->assertSame([['Projeto', 'Curso'], ['-Teste', '=x'], ["'Normal", "'Outro"]], $linhas);
    }

    public function test_projeto_com_hifen_exportado_e_reimportado_continua_um_so(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $quadro->projetos()->create(['nome' => '-Teste']);
        $total = $quadro->projetos()->count();

        foreach (['xlsx', 'csv'] as $formato) {
            Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])
                ->set('arquivo', UploadedFile::fake()->createWithContent("projetos.{$formato}", $this->exportar($formato)))
                ->assertSet('novos', [])->assertSet('erros', [])
                ->call('importar');
        }

        $this->assertSame($total, $quadro->projetos()->count());
        $this->assertSame(1, $quadro->projetos()->where('nome', '-Teste')->count());
    }
}
