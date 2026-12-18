<?php

namespace Tests\Feature;

use App\Planilhas\PainelExportado;
use Illuminate\Support\Carbon;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;
use ZipArchive;

// Exportar o Painel de dados (com o filtro de semestre da tela) em Excel e PDF; mesma permissão da tela.
// Dados de exemplo: 2026.1 (4 projetos, 3 concluídos) e 2026.2 (12 projetos, 2 concluídos, vigente).
class ExportacaoPainelTest extends TestCase
{
    private const ABAS = ['Resumo', 'Situação', 'Áreas', 'Projetos por semestre', 'Finalidade', 'Taxa de conclusão'];

    /** @return array<string, list<array>> nome da aba => linhas */
    private function abasXlsx(string $conteudo): array
    {
        $arquivo = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($arquivo, $conteudo);
        $leitor = new Reader;
        $leitor->open($arquivo);
        $abas = [];
        foreach ($leitor->getSheetIterator() as $planilha) {
            $abas[$planilha->getName()] = [];
            foreach ($planilha->getRowIterator() as $linha) {
                $abas[$planilha->getName()][] = $linha->toArray();
            }
        }
        $leitor->close();
        unlink($arquivo);

        return $abas;
    }

    private function exportarXlsx(array $parametros = []): array
    {
        $resposta = $this->get(route('painel-dados.exportar', ['formato' => 'xlsx', ...$parametros]));
        $resposta->assertOk();

        return $this->abasXlsx($resposta->streamedContent());
    }

    public function test_so_quem_ve_o_painel_exporta(): void
    {
        $this->entrarComo('ana.souza@cesmac.edu.br');
        $this->get(route('painel-dados.exportar', ['formato' => 'xlsx']))->assertForbidden();
        $this->get(route('painel-dados.exportar', ['formato' => 'pdf']))->assertForbidden();

        $this->sairDaConta();
        $this->get(route('painel-dados.exportar', ['formato' => 'xlsx']))->assertRedirect(route('login'));
    }

    public function test_formato_invalido_nao_existe(): void
    {
        $this->get('/painel-dados/exportar/csv')->assertNotFound();
    }

    public function test_excel_tem_uma_aba_por_bloco_com_numeros_como_numero(): void
    {
        $resposta = $this->get(route('painel-dados.exportar', ['formato' => 'xlsx']));

        $resposta->assertOk()->assertDownload('painel-dados.xlsx');
        $this->assertStringContainsString('spreadsheetml', $resposta->headers->get('Content-Type'));
        $abas = $this->abasXlsx($resposta->streamedContent());
        $this->assertSame(self::ABAS, array_keys($abas));

        $this->assertSame([
            ['Indicador', 'Valor'],
            ['Projetos', 16],
            ['Concluídos', 5],
            ['Concluídos (% do total)', 31],
            ['Semestres', 2],
            ['Filtro', 'Todos os semestres'],
            ['Gerado em', '15/10/2026 10:00'],
        ], $abas['Resumo']);

        $this->assertSame([['Situação', 'Projetos'], ['Em andamento', 4], ['Concluído', 5], ['Não finalizado', 2], ['Não iniciado', 5]],
            $abas['Situação']);

        $this->assertSame(['Área solicitante', 'Projetos'], $abas['Áreas'][0]);
        $this->assertSame(['Sistemas de Informação', 3], $abas['Áreas'][1]);
        $this->assertSame(['Outros (6 áreas)', 6], end($abas['Áreas']));
        $this->assertSame(16, array_sum(array_column(array_slice($abas['Áreas'], 1), 1)));

        $this->assertSame([['Semestre', 'Projetos', 'Concluídos'], ['2026.1', 4, 3], ['2026.2', 12, 2]], $abas['Projetos por semestre']);

        $this->assertSame(['Finalidade', 'Projetos'], $abas['Finalidade'][0]);
        $this->assertSame(['TCC', 6], $abas['Finalidade'][1]);
        $this->assertSame(['Não informada', 3], end($abas['Finalidade']));

        [$cabecalho, $taxa, $nota] = $abas['Taxa de conclusão'];
        $this->assertSame([['Semestre', 'Taxa de conclusão (%)'], ['2026.1', 75]], [$cabecalho, $taxa]);
        $this->assertSame(['O 2026.2 ainda está em andamento e entra no gráfico quando acabar, em 31/12.'], array_values(array_filter($nota)));
    }

    public function test_filtro_de_semestre_muda_os_numeros_menos_os_de_todos_os_semestres(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');

        $resposta = $this->get(route('painel-dados.exportar', ['formato' => 'xlsx', 'semestre' => $quadro->id]));

        $resposta->assertOk()->assertDownload('painel-dados-2026.1.xlsx');
        $abas = $this->abasXlsx($resposta->streamedContent());
        $this->assertSame([['Projetos', 4], ['Concluídos', 3], ['Concluídos (% do total)', 75], ['Semestres', 1], ['Filtro', 'Semestre 2026.1']],
            array_slice($abas['Resumo'], 1, 5));
        $this->assertSame(4, array_sum(array_column(array_slice($abas['Situação'], 1), 1)));
        $this->assertSame(4, array_sum(array_column(array_slice($abas['Áreas'], 1), 1)));
        $this->assertSame(4, array_sum(array_column(array_slice($abas['Finalidade'], 1), 1)));
        // "Por semestre" e a taxa são sempre de todos, como na tela.
        $this->assertSame([['Semestre', 'Projetos', 'Concluídos'], ['2026.1', 4, 3], ['2026.2', 12, 2]], $abas['Projetos por semestre']);
    }

    public function test_filtro_inexistente_ou_adulterado_vale_todos(): void
    {
        $this->assertSame(['Filtro', 'Todos os semestres'], $this->exportarXlsx(['semestre' => 999999])['Resumo'][5]);
        $this->assertSame(['Projetos', 16], $this->abasXlsx($this->get('/painel-dados/exportar/xlsx?semestre[]=1')->assertOk()->streamedContent())['Resumo'][1]);
    }

    public function test_excel_sem_formula(): void
    {
        $this->projetoChamado('Dea+')->forceFill(['curso_setor_solicitante' => '=HYPERLINK("http://x")'])->save();
        $arquivo = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($arquivo, $this->get(route('painel-dados.exportar', ['formato' => 'xlsx']))->streamedContent());
        $zip = new ZipArchive;
        $zip->open($arquivo);
        $xml = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $xml .= (string) $zip->getFromIndex($i);
        }
        $zip->close();
        unlink($arquivo);

        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringContainsString('=HYPERLINK', $xml);
    }

    public function test_pdf_gerado(): void
    {
        $resposta = $this->get(route('painel-dados.exportar', ['formato' => 'pdf']));

        $resposta->assertOk()->assertDownload('painel-dados.pdf');
        $this->assertSame('application/pdf', $resposta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $resposta->getContent());

        $filtrado = $this->get(route('painel-dados.exportar', ['formato' => 'pdf', 'semestre' => $this->quadroDoSemestre('2026.1')->id]));
        $filtrado->assertOk()->assertDownload('painel-dados-2026.1.pdf');
    }

    public function test_pdf_sem_projetos(): void
    {
        $this->apagarTudo();

        $this->get(route('painel-dados.exportar', ['formato' => 'pdf']))->assertOk();
        $this->assertSame([['Situação', 'Projetos'], ['Em andamento', 0], ['Concluído', 0], ['Não finalizado', 0], ['Não iniciado', 0]],
            $this->exportarXlsx()['Situação']);
    }

    public function test_html_do_pdf_tem_titulo_filtro_resumo_barras_e_nota(): void
    {
        $html = view('exportacao.painel-pdf', PainelExportado::doFiltro(null, Carbon::now())->dadosPdf())->render();

        $this->assertSeletor($html, 'img[alt="CESMAC"]', 1);
        $this->assertSeletor($html, 'h1', 1, 'Painel de dados');
        $this->assertStringContainsString('Todos os semestres', $html);
        $this->assertStringContainsString('15/10/2026', $html);
        foreach (['status', 'areas', 'semestres', 'finalidades', 'taxa'] as $chave) {
            $this->assertSeletor($html, "#bloco-{$chave} table.barras", 1);
        }
        // Uma barra por valor (duas por semestre), com o número na ponta; a taxa na escala de 0 a 100%.
        $this->assertSeletor($html, '#bloco-semestres table.barra', 4);
        $this->assertSeletor($html, '#bloco-semestres td.fim', 1, '12');
        $this->assertSeletor($html, '#bloco-taxa td[style^="width: 63%"]', 1);
        $this->assertSeletor($html, '#bloco-taxa td.fim', 1, '75%');
        $this->assertStringContainsString('Projetos por área solicitante', $html);
        $this->assertStringContainsString('O 2026.2 ainda está em andamento e entra no gráfico quando acabar, em 31/12.', $html);
    }

    public function test_cada_linha_traz_a_fracao_do_maior_valor_do_bloco(): void
    {
        $blocos = array_column(PainelExportado::doFiltro(null, Carbon::now())->blocos(), null, 'chave');

        $this->assertSame(['status', 'areas', 'semestres', 'finalidades', 'taxa'], array_keys($blocos));
        $this->assertSame('Situação dos projetos', $blocos['status']['titulo']);
        $this->assertSame(['chave' => 'em_andamento', 'rotulo' => 'Em andamento', 'valores' => [4], 'fracoes' => [0.8]], $blocos['status']['linhas'][0]);
        $this->assertSame(['chave' => null, 'rotulo' => '2026.1', 'valores' => [4, 3], 'fracoes' => [4 / 12, 3 / 12]], $blocos['semestres']['linhas'][0]);
        $this->assertSame([1.0, 2 / 12], $blocos['semestres']['linhas'][1]['fracoes']);
        $this->assertSame([1.0], $blocos['taxa']['linhas'][0]['fracoes']);
    }

    public function test_bloco_sem_valores_tem_fracao_zero(): void
    {
        $this->apagarTudo();

        $blocos = array_column(PainelExportado::doFiltro(null, Carbon::now())->blocos(), null, 'chave');

        $this->assertSame([0.0], $blocos['status']['linhas'][0]['fracoes']);
        $this->assertSame([], $blocos['taxa']['linhas']);
    }
}
