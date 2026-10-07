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

        if ($formato === 'pdf') {
            return $exportador->pdf($projetos, $quadro, $this->descreverFiltros($filtros), "{$nome}.pdf");
        }

        $linhas = [ColunasProjeto::cabecalho(), ...$projetos->map(fn (Projeto $projeto) => ColunasProjeto::linha($projeto))];

        return $formato === 'xlsx'
            ? $exportador->xlsx($linhas, "{$nome}.xlsx", "Projetos {$quadro}")
            : $exportador->csv($linhas, "{$nome}.csv");
    }

    // Planilha vazia (cabeçalho + um exemplo) para preencher e importar.
    public function modelo(string $formato, ExportadorProjetos $exportador): Response
    {
        $linhas = [
            ColunasProjeto::cabecalho(comSemestre: false),
            ['Sistema de reserva de salas', 'Biblioteca Central', 'Maria Souza', 'Ana Lima, João Silva', 'Sistemas de Informação',
                'TCC', 'Prof. Carlos', 'Reunião com o cliente às sextas', 'Em andamento', 'Concluída', 'Em andamento', 'Pendente', 'Pendente', 'Pendente'],
        ];

        return $formato === 'xlsx'
            ? $exportador->xlsx($linhas, 'modelo-importacao-projetos.xlsx', 'Projetos')
            : $exportador->csv($linhas, 'modelo-importacao-projetos.csv');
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
