<?php

namespace Tests\Feature;

use App\Models\Publicacao;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

// Exportar a aba Publicações (com os filtros da tela) em Excel e PDF; só a CITEC.
class ExportacaoPublicacoesTest extends TestCase
{
    private const CABECALHO = ['Projeto', 'Semestre', 'Android', 'iOS', 'Web', 'Registro'];

    private function linhasXlsx(string $conteudo): array
    {
        $arquivo = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($arquivo, $conteudo);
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

        return $linhas;
    }

    public function test_excel_traz_as_colunas_e_os_rotulos_completos(): void
    {
        $this->projetoChamado('AgilPlack')->publicacao()->create(['android' => 'recusado', 'android_motivo' => 'Sem conta de loja',
            'ios' => 'sim', 'web' => 'nao_publicavel', 'registro' => 'registrado', 'registro_numero' => 'BR 51 2024 000565 0']);
        $this->projetoChamado('Nosso Lar')->publicacao()->create(['registro' => 'solicitado']);

        $resposta = $this->get(route('publicacoes.exportar', ['formato' => 'xlsx']));

        $resposta->assertOk()->assertDownload('publicacoes.xlsx');
        $this->assertStringContainsString('spreadsheetml', $resposta->headers->get('Content-Type'));
        $linhas = $this->linhasXlsx($resposta->streamedContent());
        $this->assertSame(['Publicações. 5 projetos concluídos.'], array_values(array_filter($linhas[0], fn ($valor) => $valor !== '')));
        $this->assertSame(self::CABECALHO, $linhas[1]);
        $this->assertCount(7, $linhas);
        $this->assertSame(['Frontend acessível p/ mulheres: formação técnica com WCAG', 'Identifica foto', 'AgilPlack', 'Nosso Lar', 'Prof. I.A.'],
            array_column(array_slice($linhas, 2), 0));

        $porNome = array_column(array_slice($linhas, 2), null, 0);
        $this->assertSame(['AgilPlack', '2026.1', 'Recusado (Sem conta de loja)', 'Sim', 'Não publicável', 'BR 51 2024 000565 0'], $porNome['AgilPlack']);
        $this->assertSame(['Nosso Lar', '2026.1', '', '', '', 'Solicitado'], $porNome['Nosso Lar']);
        $this->assertSame(['Identifica foto', '2026.2', '', '', '', ''], $porNome['Identifica foto']);
    }

    public function test_excel_respeita_os_filtros_da_tela(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');

        $linhas = $this->linhasXlsx($this->get(route('publicacoes.exportar', ['formato' => 'xlsx', 'semestre' => $quadro->id, 'q' => 'nosso']))->streamedContent());

        $this->assertSame(['Publicações. 1 de 5 projetos concluídos. Semestre: 2026.1 · Busca: nosso'],
            array_values(array_filter($linhas[0], fn ($valor) => $valor !== '')));
        $this->assertSame(['Nosso Lar'], array_column(array_slice($linhas, 2), 0));
    }

    public function test_pdf_com_as_logos(): void
    {
        $resposta = $this->get(route('publicacoes.exportar', ['formato' => 'pdf']));

        $resposta->assertOk()->assertDownload('publicacoes.pdf');
        $this->assertSame('application/pdf', $resposta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $resposta->getContent());
    }

    public function test_html_do_pdf_tem_as_duas_logos_o_titulo_e_as_colunas(): void
    {
        $this->projetoChamado('AgilPlack')->publicacao()->create(['android' => 'recusado', 'android_motivo' => 'Sem conta de loja']);
        $projetos = Publicacao::projetosConcluidos()->get();

        $html = view('exportacao.publicacoes-pdf', ['projetos' => $projetos, 'titulo' => 'Publicações', 'resumo' => '5 projetos concluídos'])->render();

        $this->assertSeletor($html, 'img[alt="CESMAC"]', 1);
        $this->assertSeletor($html, 'img[alt="CITEC"]', 1);
        $this->assertSeletor($html, 'h1', 1, 'Publicações');
        $titulos = $this->assertSeletor($html, 'table.projetos thead th', 6)->each(fn ($th) => trim($th->text()));
        $this->assertSame(self::CABECALHO, $titulos);
        $this->assertSeletor($html, 'table.projetos tbody tr', 5);
        $this->assertStringContainsString('Recusado (Sem conta de loja)', $html);
    }

    // Parâmetro adulterado (lista em vez de texto) vale como filtro vazio, sem erro.
    public function test_filtro_em_forma_de_lista_e_ignorado(): void
    {
        $linhas = $this->linhasXlsx($this->get('/publicacoes/exportar/xlsx?semestre[]=1&q[]=x')->assertOk()->streamedContent());

        $this->assertCount(7, $linhas);
    }

    public function test_formato_invalido_nao_existe(): void
    {
        $this->get('/publicacoes/exportar/csv')->assertNotFound();
    }

    public function test_so_a_citec_exporta(): void
    {
        $this->entrarComo('ana.souza@cesmac.edu.br');

        $this->get(route('publicacoes.exportar', ['formato' => 'xlsx']))->assertForbidden();
        $this->get(route('publicacoes.exportar', ['formato' => 'pdf']))->assertForbidden();
    }
}
