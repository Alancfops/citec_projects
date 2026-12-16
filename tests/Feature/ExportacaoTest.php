<?php

namespace Tests\Feature;

use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

// Exportar os projetos de um semestre (com os filtros da tela) em CSV, Excel e PDF.
class ExportacaoTest extends TestCase
{
    // As colunas que aparecem nos dois modelos de planilha do setor (sem Contato), mais as Matrículas e o Hash:
    // os testes exportam como CITEC, que edita projetos (PlanilhaMatriculasTest cobre quem não edita).
    private const CABECALHO = ['Semestre', 'Projeto', 'Nome App', 'Dev(s)', 'Professor(a)', 'Aluno solicitante', 'Curso', 'Orientador', 'Matrículas', 'Hash', 'Status'];

    // O modelo de importação: sem Semestre e sem Hash (o hash não se importa).
    private const CABECALHO_MODELO = ['Projeto', 'Nome App', 'Dev(s)', 'Professor(a)', 'Aluno solicitante', 'Curso', 'Orientador', 'Matrículas', 'Status'];

    private function linhasCsv(string $conteudo): array
    {
        $this->assertStringStartsWith("\u{FEFF}", $conteudo, 'BOM para o Excel abrir em UTF-8');
        $linhas = preg_split('/\r?\n/', trim(substr($conteudo, 3)));

        return array_map(fn ($linha) => str_getcsv($linha, ';', '"', ''), $linhas);
    }

    public function test_csv_traz_resumo_cabecalho_e_uma_linha_por_projeto_do_semestre(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $resposta = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv']));

        $resposta->assertOk();
        $this->assertStringContainsString('text/csv', $resposta->headers->get('Content-Type'));
        $this->assertStringContainsString('projetos-2026.2.csv', $resposta->headers->get('Content-Disposition'));
        $linhas = $this->linhasCsv($resposta->streamedContent());
        $this->assertSame(['Projetos do semestre 2026.2. 12 projetos.'], $linhas[0]);
        $this->assertSame(self::CABECALHO, $linhas[1]);
        $this->assertCount(14, $linhas);

        $inclusao = collect($linhas)->first(fn ($linha) => str_starts_with($linha[1] ?? '', 'Inclusão digital'));
        $this->assertSame(['2026.2', '', 'João Lima, Rafa Torres', 'Tacy', 'Carlos Silva', 'Sistemas de Informação', 'Tacy', '', '', 'Em andamento'],
            [$inclusao[0], ...array_slice($inclusao, 2)]);
    }

    public function test_resumo_conta_o_filtrado_sobre_o_total_e_descreve_o_filtro(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', 'status' => 'concluido']))->streamedContent());
        $this->assertSame(['Projetos do semestre 2026.2. 2 de 12 projetos. Status: Concluído'], $linhas[0]);
        $this->assertCount(4, $linhas);
    }

    public function test_exportacao_nao_tem_contato_finalidade_observacao_nem_etapas(): void
    {
        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $this->quadroDoSemestre('2026.2'), 'formato' => 'csv']))->streamedContent());
        $this->assertSame([], array_intersect(['Contato', 'Finalidade', 'Observação', 'Requisitos', 'Publicação', 'Transferido de'], $linhas[1]));
    }

    public function test_exportacao_respeita_busca_filtro_e_ordem(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', 'status' => 'concluido', 'sort' => 'nome', 'dir' => 'desc']))->streamedContent());
        $this->assertSame(['Identifica foto', 'Frontend acessível p/ mulheres: formação técnica com WCAG'], array_column(array_slice($linhas, 2), 1));
    }

    public function test_texto_que_parece_formula_sai_como_texto(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $quadro->projetos()->create(['nome' => '=HYPERLINK("http://x")', 'professor_cliente' => '+55 82']);
        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', 'q' => 'hyperlink']))->streamedContent());
        $this->assertSame(["'=HYPERLINK(\"http://x\")", "'+55 82"], [$linhas[2][1], $linhas[2][4]]);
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

        $this->assertSame(['Projetos do semestre 2026.1. 4 projetos.'], array_values(array_filter($linhas[0], fn ($valor) => $valor !== '')));
        $this->assertSame(self::CABECALHO, $linhas[1]);
        $this->assertCount(6, $linhas);
        $this->assertContains('Nosso Lar', array_column($linhas, 1));
    }

    public function test_pdf_para_imprimir(): void
    {
        $resposta = $this->get(route('quadros.exportar', ['quadro' => $this->quadroDoSemestre('2026.2'), 'formato' => 'pdf']));
        $resposta->assertOk();
        $this->assertSame('application/pdf', $resposta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $resposta->getContent());
    }

    private function htmlPdf(string $resumo = '3 de 12 projetos · Status: Concluído'): string
    {
        $quadro = $this->quadroDoSemestre('2026.2');

        return view('exportacao.pdf', [
            'quadro' => $quadro,
            'projetos' => $quadro->projetos()->with('etapas')->get(),
            'titulo' => 'Projetos do semestre 2026.2',
            'resumo' => $resumo,
        ])->render();
    }

    public function test_pdf_tem_as_duas_logos_titulo_e_resumo(): void
    {
        $html = $this->htmlPdf();
        $this->assertSeletor($html, 'img[alt="CESMAC"]', 1);
        $this->assertSeletor($html, 'img[alt="CITEC"]', 1);
        $this->assertSeletor($html, 'h1', 1, '/Projetos do semestre 2026\.2/');
        $this->assertStringContainsString('3 de 12 projetos · Status: Concluído', $html);
        $this->assertSeletor($html, 'table.projetos tbody tr', 12);
    }

    public function test_pdf_colunas_sem_contato_e_com_aluno_solicitante(): void
    {
        $titulos = $this->assertSeletor($this->htmlPdf(), 'table.projetos thead th', 7)->each(fn ($th) => trim($th->text()));
        $this->assertSame(['Projeto', 'Dev(s)', 'Professor(a)', 'Aluno solicitante', 'Curso', 'Orientador', 'Status'], $titulos);
    }

    public function test_pdf_baixado_leva_titulo_e_resumo_do_filtro(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'pdf', 'status' => 'concluido']))
            ->assertOk()->assertDownload('projetos-2026.2.pdf');
    }

    public function test_coluna_hash_traz_o_hash_do_projeto_para_quem_edita(): void
    {
        $this->projetoChamado('Identifica foto')->update(['hash' => 'a3f5c9e1d2b4']);
        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $this->quadroDoSemestre('2026.2'), 'formato' => 'csv']))->streamedContent());

        $coluna = array_search('Hash', $linhas[1], true);
        $this->assertSame(array_search('Matrículas', $linhas[1], true) + 1, $coluna, 'logo depois de Matrículas');
        $valores = array_column(array_slice($linhas, 2), $coluna, 1);
        $this->assertSame('a3f5c9e1d2b4', $valores['Identifica foto']);
        $this->assertSame('', $valores['Biomedcells 2.0'], 'vazia sem hash');
    }

    public function test_quem_nao_edita_projetos_nao_ve_a_coluna_hash(): void
    {
        $this->projetoChamado('Identifica foto')->update(['hash' => 'a3f5c9e1d2b4']);
        $this->entrarComo('ana.souza@cesmac.edu.br'); // Professora de TCC: exporta, não edita

        $conteudo = $this->get(route('quadros.exportar', ['quadro' => $this->quadroDoSemestre('2026.2'), 'formato' => 'csv']))->streamedContent();
        $this->assertNotContains('Hash', $this->linhasCsv($conteudo)[1]);
        $this->assertStringNotContainsString('a3f5c9e1d2b4', $conteudo);
    }

    public function test_formato_desconhecido_responde_404(): void
    {
        $this->get('/quadros/'.$this->quadroDoSemestre('2026.2')->id.'/exportar/doc')->assertNotFound();
    }

    public function test_modelo_de_importacao_em_csv_e_excel(): void
    {
        $linhas = $this->linhasCsv($this->get(route('importacao.modelo', 'csv'))->assertOk()->streamedContent());
        $this->assertSame(self::CABECALHO_MODELO, $linhas[0]); // sem Semestre, sem Hash e sem linha de resumo
        $this->assertCount(2, $linhas, 'cabeçalho + uma linha de exemplo');
        $this->assertNotContains('Publicação', array_merge(...$linhas));

        $this->get(route('importacao.modelo', 'xlsx'))->assertOk();
        $this->get('/importacao/modelo.pdf')->assertNotFound();
    }

    // --- Aviso antes de exportar ---

    public function test_aviso_sem_filtro_mostra_o_total(): void
    {
        $aviso = $this->assertSeletor($this->get('/')->getContent(), '[data-aviso-exportacao]', 1)->text();
        $this->assertMatchesRegularExpression('/Vai exportar\s+os 12 projetos\s+de 2026\.2/', $aviso);
    }

    public function test_aviso_com_filtro_mostra_parcial_e_link_do_semestre_inteiro(): void
    {
        $html = $this->get('/?status=concluido')->getContent();
        $aviso = $this->assertSeletor($html, '[data-aviso-exportacao]', 1)->text();
        $this->assertMatchesRegularExpression('/Vai exportar\s+2 de 12 projetos\s+de 2026\.2, filtrados por Status: Concluído/', $aviso);
        $inteiro = $this->assertSeletor($html, 'input[name=formato][value=csv]', 1)->attr('data-inteiro');
        $this->assertStringNotContainsString('status=', $inteiro);
        $this->assertSeletor($html, 'label', null, '/Semestre inteiro/');
    }

    public function test_aviso_com_filtro_que_zera_a_lista(): void
    {
        $html = $this->get('/?q=zzzz-nada')->getContent();
        $this->assertMatchesRegularExpression('/0 de 12 projetos/', $this->assertSeletor($html, '[data-aviso-exportacao]', 1)->text());
        $this->assertSeletor($html, 'input[name=escopo][value=inteiro]', 1);

        $linhas = $this->linhasCsv($this->get(route('quadros.exportar', ['quadro' => $this->quadroDoSemestre('2026.2'), 'formato' => 'csv', 'q' => 'zzzz-nada']))->streamedContent());
        $this->assertCount(2, $linhas, 'resumo + cabeçalho, nenhum projeto');
    }
}
