<?php

namespace Tests\Feature;

use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

// Exportar os projetos de um semestre (com os filtros da tela) em CSV, Excel e PDF.
class ExportacaoTest extends TestCase
{
    private const CABECALHO = ['Semestre', 'Nome do projeto', 'Professor/Cliente', 'Aluno solicitante', 'Dev(s)', 'Curso/setor',
        'Finalidade', 'Orientador', 'Observação', 'Status', 'Requisitos', 'Prototipagem', 'Desenvolvimento', 'Validação', 'Publicação', 'Transferido de'];

    private function linhasCsv(string $conteudo): array
    {
        $this->assertStringStartsWith("\u{FEFF}", $conteudo, 'BOM para o Excel abrir em UTF-8');
        $linhas = preg_split('/\r?\n/', trim(substr($conteudo, 3)));

        return array_map(fn ($linha) => str_getcsv($linha, ';', '"', ''), $linhas);
    }

    public function test_csv_traz_cabecalho_e_uma_linha_por_projeto_do_semestre(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $resposta = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv']));

        $resposta->assertOk();
        $this->assertStringContainsString('text/csv', $resposta->headers->get('Content-Type'));
        $this->assertStringContainsString('projetos-2026.2.csv', $resposta->headers->get('Content-Disposition'));
        $linhas = $this->linhasCsv($resposta->streamedContent());
        $this->assertSame(self::CABECALHO, $linhas[0]);
        $this->assertCount(13, $linhas);

        $inclusao = collect($linhas)->first(fn ($linha) => str_starts_with($linha[1], 'Inclusão digital'));
        $this->assertSame(['2026.2', 'Tacy', 'Carlos Silva', 'João Lima, Rafa Torres', 'Sistemas de Informação', 'TCC', 'Tacy', '', 'Em andamento',
            'Em andamento', 'Pendente', 'Pendente', 'Pendente', 'Pendente', ''], [$inclusao[0], ...array_slice($inclusao, 2)]);
    }

    public function test_exportacao_respeita_busca_filtro_e_ordem(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', 'status' => 'concluido', 'sort' => 'nome', 'dir' => 'desc']))->streamedContent());
        $this->assertSame(['Identifica foto', 'Frontend acessível p/ mulheres: formação técnica com WCAG'], array_column(array_slice($linhas, 1), 1));
    }

    public function test_texto_que_parece_formula_sai_como_texto(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $quadro->projetos()->create(['nome' => '=HYPERLINK("http://x")', 'professor_cliente' => '+55 82']);
        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', 'q' => 'hyperlink']))->streamedContent());
        $this->assertSame(["'=HYPERLINK(\"http://x\")", "'+55 82"], [$linhas[1][1], $linhas[1][2]]);
    }

    public function test_excel_tem_as_mesmas_colunas_e_linhas(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');
        $resposta = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'xlsx']));
        $resposta->assertOk();
        $this->assertStringContainsString('spreadsheetml', $resposta->headers->get('Content-Type'));

        $arquivo = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($arquivo, $resposta->streamedContent());
        $leitor = new Reader;
        $leitor->open($arquivo);
        $linhas = [];
        foreach ($leitor->getSheetIterator() as $planilha) {
            foreach ($planilha->getRowIterator() as $linha) {
                $linhas[] = $linha->toArray();
            }
            break;
        }
        $leitor->close();
        unlink($arquivo);

        $this->assertSame(self::CABECALHO, $linhas[0]);
        $this->assertCount(5, $linhas);
        $this->assertContains('Nosso Lar', array_column($linhas, 1));
    }

    public function test_pdf_para_imprimir(): void
    {
        $resposta = $this->get(route('quadros.exportar', ['quadro' => $this->quadroDoSemestre('2026.2'), 'formato' => 'pdf']));
        $resposta->assertOk();
        $this->assertSame('application/pdf', $resposta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $resposta->getContent());
    }

    public function test_pdf_monta_a_tabela_com_titulo_e_os_projetos(): void
    {
        $html = view('exportacao.pdf', [
            'quadro' => $this->quadroDoSemestre('2026.2'),
            'projetos' => $this->quadroDoSemestre('2026.2')->projetos()->with('etapas')->get(),
            'filtros' => 'Status: Concluído',
        ])->render();
        $this->assertSeletor($html, 'h1', 1, '/Projetos do semestre 2026\.2/');
        $this->assertSeletor($html, 'table.projetos tbody tr', 12);
        $this->assertStringContainsString('Status: Concluído', $html);
    }

    public function test_formato_desconhecido_responde_404(): void
    {
        $this->get('/quadros/'.$this->quadroDoSemestre('2026.2')->id.'/exportar/doc')->assertNotFound();
    }

    public function test_modelo_de_importacao_em_csv_e_excel(): void
    {
        $linhas = $this->linhasCsv($this->get(route('importacao.modelo', 'csv'))->assertOk()->streamedContent());
        $this->assertSame(array_slice(self::CABECALHO, 1, -1), $linhas[0]); // sem Semestre e sem "Transferido de"
        $this->assertCount(2, $linhas, 'cabeçalho + uma linha de exemplo');

        $this->get(route('importacao.modelo', 'xlsx'))->assertOk();
        $this->get('/importacao/modelo.pdf')->assertNotFound();
    }
}
