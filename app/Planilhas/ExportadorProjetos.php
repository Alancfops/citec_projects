<?php

namespace App\Planilhas;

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
    // Linhas = listas de valores; a primeira é o cabeçalho.
    public function csv(array $linhas, string $nomeArquivo): StreamedResponse
    {
        return response()->streamDownload(function () use ($linhas) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\u{FEFF}");
            foreach ($linhas as $linha) {
                fputcsv($saida, array_map([ColunasProjeto::class, 'semFormula'], $linha), ';', '"', '', "\r\n");
            }
            fclose($saida);
        }, $nomeArquivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function xlsx(array $linhas, string $nomeArquivo, string $nomeAba = 'Projetos'): StreamedResponse
    {
        return response()->streamDownload(function () use ($linhas, $nomeAba) {
            $opcoes = new Options;
            foreach ([1 => 10, 2 => 48, 3 => 22, 4 => 20, 5 => 28, 6 => 24, 7 => 18, 8 => 20, 9 => 16] as $coluna => $largura) {
                $opcoes->setColumnWidth($largura, $coluna);
            }
            $escritor = new Writer($opcoes);
            $escritor->openToFile('php://output');
            $escritor->getCurrentSheet()->setName(mb_substr($nomeAba, 0, 31));
            foreach ($linhas as $indice => $linha) {
                $valores = array_map(fn ($valor) => (string) ColunasProjeto::semFormula($valor), $linha);
                $escritor->addRow($indice === 0
                    ? Row::fromValuesWithStyle($valores, new Style(fontBold: true, backgroundColor: 'EEF2FA'))
                    : Row::fromValues($valores));
            }
            $escritor->close();
        }, $nomeArquivo, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function pdf(Collection $projetos, $quadro, string $filtros, string $nomeArquivo): Response
    {
        return Pdf::loadView('exportacao.pdf', compact('projetos', 'quadro', 'filtros'))
            ->setPaper('a4', 'landscape')
            ->download($nomeArquivo);
    }
}
