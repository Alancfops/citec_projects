<?php

namespace App\Planilhas;

use App\Models\Quadro;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Gera a planilha de projetos para baixar: CSV (UTF-8 com BOM e ";", como o Excel brasileiro abre
// direto), Excel (.xlsx) ou PDF para imprimir.
class ExportadorProjetos
{
    // Linhas = listas de valores; a primeira é o cabeçalho. O resumo (o que foi exportado e com quais
    // filtros) vai numa linha própria acima do cabeçalho: o arquivo circula sem a tela.
    public function csv(array $linhas, string $nomeArquivo, ?string $resumo = null): StreamedResponse
    {
        return response()->streamDownload(function () use ($linhas, $resumo) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\u{FEFF}");
            foreach ($resumo === null ? $linhas : [[$resumo], ...$linhas] as $linha) {
                fputcsv($saida, array_map([ColunasProjeto::class, 'semFormula'], $linha), ';', '"', '', "\r\n");
            }
            fclose($saida);
        }, $nomeArquivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Larguras padrão: as colunas da planilha de projetos (Semestre, Projeto, Nome App, Dev(s), ...); as que
    // passam do fim da lista ficam com a largura padrão. Outra planilha (ex.: Publicações) passa as suas, coluna (1 em diante) => largura.
    private const LARGURAS_PROJETOS = [1 => 10, 2 => 48, 3 => 24, 4 => 28, 5 => 22, 6 => 22, 7 => 26, 8 => 20, 9 => 24, 10 => 20];

    public function xlsx(array $linhas, string $nomeArquivo, string $nomeAba = 'Projetos', ?string $resumo = null, array $larguras = self::LARGURAS_PROJETOS): StreamedResponse
    {
        return response()->streamDownload(function () use ($linhas, $nomeAba, $resumo, $larguras) {
            $opcoes = new Options;
            foreach ($larguras as $coluna => $largura) {
                $opcoes->setColumnWidth($largura, $coluna);
            }
            $escritor = new Writer($opcoes);
            $escritor->openToFile('php://output');
            $escritor->getCurrentSheet()->setName(mb_substr($nomeAba, 0, 31));
            if ($resumo !== null) {
                $escritor->addRow(Row::fromValuesWithStyle([$resumo], new Style(fontItalic: true), detectFormulas: false));
            }
            foreach ($linhas as $indice => $linha) {
                // Texto sempre como célula de texto (detectFormulas: false): "=..." não vira fórmula e não precisa
                // do apóstrofo do CSV.
                $valores = array_map(fn ($valor) => (string) $valor, $linha);
                $escritor->addRow($indice === 0
                    ? Row::fromValuesWithStyle($valores, new Style(fontBold: true, backgroundColor: 'EEF2FA'), detectFormulas: false)
                    : Row::fromValues($valores, detectFormulas: false));
            }
            $escritor->close();
        }, $nomeArquivo, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    // Várias abas (nome => linhas, a primeira é o cabeçalho), como o Painel de dados. Números ficam número; o
    // texto vai como célula de texto (detectFormulas: false), então nada vira fórmula.
    public function xlsxComAbas(array $abas, string $nomeArquivo): StreamedResponse
    {
        return response()->streamDownload(function () use ($abas) {
            $escritor = new Writer;
            $escritor->openToFile('php://output');
            $primeira = true;
            foreach ($abas as $nomeAba => $linhas) {
                $aba = $primeira ? $escritor->getCurrentSheet() : $escritor->addNewSheetAndMakeItCurrent();
                $primeira = false;
                $aba->setName(mb_substr($nomeAba, 0, 31));
                $aba->setColumnWidth(36, 1);
                foreach ($linhas as $indice => $linha) {
                    $escritor->addRow($indice === 0
                        ? Row::fromValuesWithStyle($linha, new Style(fontBold: true, backgroundColor: 'EEF2FA'), detectFormulas: false)
                        : Row::fromValues($linha, detectFormulas: false));
                }
            }
            $escritor->close();
        }, $nomeArquivo, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    // A4 deitado, com "Página X de Y" no rodapé de cada folha (o cabeçalho da tabela se repete).
    public function pdf(Collection $projetos, Quadro $quadro, string $titulo, string $resumo, string $nomeArquivo): Response
    {
        return $this->pdfDaView('exportacao.pdf', compact('projetos', 'quadro', 'titulo', 'resumo'), $nomeArquivo);
    }

    // Qualquer view de PDF (ex.: exportacao.publicacoes-pdf) no mesmo papel e com o mesmo rodapé.
    public function pdfDaView(string $view, array $dados, string $nomeArquivo): Response
    {
        $pdf = Pdf::loadView($view, $dados)->setPaper('a4', 'landscape');
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text($canvas->get_width() - 92, $canvas->get_height() - 22, 'Página {PAGE_NUM} de {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 7, [0.443, 0.443, 0.478]);

        return $pdf->download($nomeArquivo);
    }
}
