<?php

namespace App\Http\Controllers;

use App\Models\Projeto;
use App\Models\Publicacao;
use App\Models\Quadro;
use App\Planilhas\ColunasProjeto;
use App\Planilhas\ExportadorProjetos;
use App\Planilhas\PainelExportado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ExportacaoController extends Controller
{
    // Os projetos do semestre com a busca, o filtro e a ordem da tela (os mesmos parâmetros da URL do quadro).
    public function projetos(Request $request, Quadro $quadro, string $formato, ExportadorProjetos $exportador): Response
    {
        $filtros = array_map(fn ($valor) => is_string($valor) ? $valor : null, $request->only(['q', 'status', 'sort', 'dir', 'finalidade']));
        $filtros['status'] = Projeto::filtroDeStatusPara($filtros['status'] ?? null, $request->user());
        $finalidades = array_filter(explode(',', (string) ($filtros['finalidade'] ?? '')));
        $projetos = $quadro->projetosVisiveisPara($request->user())->getQuery()
            ->filtrar($filtros['q'] ?? null, $filtros['status'] ?? null, $filtros['sort'] ?? null, $filtros['dir'] ?? null, $finalidades)
            ->with(['etapas', 'quadro', 'quadroOrigem'])
            ->get();
        $nome = "projetos-{$quadro}";

        $descricao = ColunasProjeto::descreverFiltros($filtros);
        $total = $quadro->projetosVisiveisPara($request->user())->count();

        if ($formato === 'pdf') {
            return $exportador->pdf($projetos, $quadro, "Projetos do semestre {$quadro}", $this->resumo($projetos->count(), $this->contagem($total), $descricao, ' · '),
                "{$nome}.pdf");
        }

        // Matrículas (dado pessoal) e Hash (balanço interno): só para a CITEC.
        $comMatriculas = Gate::allows('matriculas');
        $comHash = Gate::allows('hash');
        $linhas = [ColunasProjeto::cabecalho(comMatriculas: $comMatriculas, comHash: $comHash),
            ...$projetos->map(fn (Projeto $projeto) => ColunasProjeto::linha($projeto, comMatriculas: $comMatriculas, comHash: $comHash))];
        $resumo = "Projetos do semestre {$quadro}. ".$this->resumo($projetos->count(), $this->contagem($total), $descricao, '. ').($descricao === '' ? '.' : '');

        return $formato === 'xlsx'
            ? $exportador->xlsx($linhas, "{$nome}.xlsx", "Projetos {$quadro}", $resumo)
            : $exportador->csv($linhas, "{$nome}.csv", $resumo);
    }

    // A aba Publicações com os filtros da tela (semestre = id do quadro, q = busca no nome).
    public function publicacoes(Request $request, string $formato, ExportadorProjetos $exportador): Response
    {
        $texto = fn (string $parametro) => is_string($valor = $request->query($parametro)) ? trim($valor) : '';
        $quadro = Publicacao::quadroDoFiltro($texto('semestre'));
        $busca = $texto('q');
        $projetos = Publicacao::projetosConcluidos($quadro, $busca)->get();

        $filtros = implode(' · ', array_filter([
            $quadro ? "Semestre: {$quadro->semestre}" : null,
            $busca !== '' ? "Busca: {$busca}" : null,
        ]));
        $total = $filtros === '' ? $projetos->count() : Publicacao::projetosConcluidos()->count();
        $contagem = $this->contagem($total, ' concluído', ' concluídos');

        if ($formato === 'pdf') {
            return $exportador->pdfDaView('exportacao.publicacoes-pdf', [
                'projetos' => $projetos,
                'titulo' => 'Publicações',
                'resumo' => $this->resumo($projetos->count(), $contagem, $filtros, ' · '),
            ], 'publicacoes.pdf');
        }

        $campos = ['android', 'ios', 'web', 'registro'];
        $linhas = [['Projeto', 'Semestre', 'Android', 'iOS', 'Web', 'Registro'],
            ...$projetos->map(fn (Projeto $projeto) => [$projeto->nome, $projeto->quadro->semestre,
                ...array_map(fn ($campo) => $projeto->publicacao?->rotuloCompleto($campo) ?? '', $campos)])];
        $resumo = 'Publicações. '.$this->resumo($projetos->count(), $contagem, $filtros, '. ').($filtros === '' ? '.' : '');

        return $exportador->xlsx($linhas, 'publicacoes.xlsx', 'Publicações', $resumo, [1 => 48, 2 => 10, 3 => 30, 4 => 30, 5 => 30, 6 => 26]);
    }

    // O Painel de dados com o filtro de semestre da tela (semestre = id do quadro; vazio ou inexistente = todos).
    public function painel(Request $request, string $formato, ExportadorProjetos $exportador): Response
    {
        $painel = PainelExportado::doFiltro($request->query('semestre'), now());

        return $formato === 'pdf'
            ? $exportador->pdfDaView('exportacao.painel-pdf', $painel->dadosPdf(), $painel->nomeArquivo('pdf'))
            : $exportador->xlsxComAbas($painel->abasXlsx(), $painel->nomeArquivo('xlsx'));
    }

    // Planilha vazia (cabeçalho + um exemplo) para preencher e importar.
    public function modelo(string $formato, ExportadorProjetos $exportador): Response
    {
        $comMatriculas = Gate::allows('matriculas');
        $linhas = [
            ColunasProjeto::cabecalho(comSemestre: false, comMatriculas: $comMatriculas),
            ['Sistema de reserva de salas', 'Reserva Fácil', 'Ana Lima, João Silva', 'Prof. Paula Reis', 'Maria Souza', 'Sistemas de Informação', 'Prof. Carlos',
                ...($comMatriculas ? ['2021104455, paula.reis'] : []), 'Em andamento'],
        ];

        return $formato === 'xlsx'
            ? $exportador->xlsx($linhas, 'modelo-importacao-projetos.xlsx', 'Projetos')
            : $exportador->csv($linhas, 'modelo-importacao-projetos.csv');
    }

    // "4 de 19 projetos<separador>Status: Concluído" (com filtro) ou "19 projetos" (sem).
    private function resumo(int $exportados, string $contagem, string $filtros, string $separador): string
    {
        return $filtros === '' ? $contagem : "{$exportados} de {$contagem}{$separador}{$filtros}";
    }

    private function contagem(int $total, string $singular = '', string $plural = ''): string
    {
        return $total === 1 ? "1 projeto{$singular}" : "{$total} projetos{$plural}";
    }
}
