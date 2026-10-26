<?php

namespace App\Http\Controllers;

use App\Models\Projeto;
use App\Models\Quadro;
use App\Planilhas\ColunasProjeto;
use App\Planilhas\ExportadorProjetos;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExportacaoController extends Controller
{
    // Os projetos do semestre com a busca, o filtro e a ordem da tela (os mesmos parâmetros da URL do quadro).
    public function projetos(Request $request, Quadro $quadro, string $formato, ExportadorProjetos $exportador): Response
    {
        $filtros = array_map(fn ($valor) => is_string($valor) ? $valor : null, $request->only(['q', 'status', 'sort', 'dir', 'finalidade']));
        $finalidades = array_filter(explode(',', (string) ($filtros['finalidade'] ?? '')));
        $projetos = $quadro->projetos()->getQuery()
            ->filtrar($filtros['q'] ?? null, $filtros['status'] ?? null, $filtros['sort'] ?? null, $filtros['dir'] ?? null, $finalidades)
            ->with(['etapas', 'quadro', 'quadroOrigem'])
            ->get();
        $nome = "projetos-{$quadro}";

        $descricao = $this->descreverFiltros($filtros);
        $total = $quadro->projetos()->count();

        if ($formato === 'pdf') {
            return $exportador->pdf($projetos, $quadro, "Projetos do semestre {$quadro}", $this->resumo($projetos->count(), $total, $descricao, ' · '),
                false, "{$nome}.pdf");
        }

        $linhas = [ColunasProjeto::cabecalho(), ...$projetos->map(fn (Projeto $projeto) => ColunasProjeto::linha($projeto))];
        $resumo = "Projetos do semestre {$quadro}. ".$this->resumo($projetos->count(), $total, $descricao, '. ').($descricao === '' ? '.' : '');

        return $formato === 'xlsx'
            ? $exportador->xlsx($linhas, "{$nome}.xlsx", "Projetos {$quadro}", $resumo)
            : $exportador->csv($linhas, "{$nome}.csv", $resumo);
    }

    // Planilha vazia (cabeçalho + um exemplo) para preencher e importar.
    public function modelo(string $formato, ExportadorProjetos $exportador): Response
    {
        $linhas = [
            ColunasProjeto::cabecalho(comSemestre: false),
            ['Sistema de reserva de salas', 'Ana Lima, João Silva', 'Prof. Paula Reis', 'Maria Souza', 'Sistemas de Informação', 'Prof. Carlos', 'Em andamento'],
        ];

        return $formato === 'xlsx'
            ? $exportador->xlsx($linhas, 'modelo-importacao-projetos.xlsx', 'Projetos')
            : $exportador->csv($linhas, 'modelo-importacao-projetos.csv');
    }

    // "4 de 19 projetos<separador>Status: Concluído" (com filtro) ou "19 projetos" (sem).
    private function resumo(int $exportados, int $total, string $filtros, string $separador): string
    {
        $contagem = $total === 1 ? '1 projeto' : "{$total} projetos";

        return $filtros === '' ? $contagem : "{$exportados} de {$contagem}{$separador}{$filtros}";
    }

    private function descreverFiltros(array $filtros): string
    {
        $partes = [];
        if (filled($filtros['q'] ?? null)) {
            $partes[] = "Busca: “{$filtros['q']}”";
        }
        if (in_array($filtros['status'] ?? null, Projeto::STATUS, true)) {
            $partes[] = 'Status: '.Projeto::rotuloDoStatus($filtros['status']);
        }
        $finalidades = array_intersect(explode(',', (string) ($filtros['finalidade'] ?? '')), [...Projeto::FINALIDADES, Projeto::FILTRO_SEM_FINALIDADE]);
        if ($finalidades !== []) {
            $partes[] = 'Finalidade: '.implode(', ', array_map(fn ($chave) => Projeto::ROTULOS_FINALIDADE[$chave] ?? 'Não informada', $finalidades));
        }

        return implode('. ', $partes);
    }
}
