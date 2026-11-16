<?php

namespace App\Http\Controllers;

use App\Models\Projeto;
use App\Models\Quadro;
use App\Planilhas\ColunasProjeto;
use App\Planilhas\ExportadorProjetos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ExportacaoController extends Controller
{
    // Os projetos do semestre com a busca, o filtro e a ordem da tela (os mesmos parâmetros da URL do quadro).
    public function projetos(Request $request, Quadro $quadro, string $formato, ExportadorProjetos $exportador): Response
    {
        $filtros = array_map(fn ($valor) => is_string($valor) ? $valor : null, $request->only(['q', 'status', 'sort', 'dir', 'finalidade']));
        $finalidades = array_filter(explode(',', (string) ($filtros['finalidade'] ?? '')));
        $projetos = $quadro->projetosVisiveisPara($request->user())->getQuery()
            ->filtrar($filtros['q'] ?? null, $filtros['status'] ?? null, $filtros['sort'] ?? null, $filtros['dir'] ?? null, $finalidades)
            ->with(['etapas', 'quadro', 'quadroOrigem'])
            ->get();
        $nome = "projetos-{$quadro}";

        $descricao = ColunasProjeto::descreverFiltros($filtros);
        $total = $quadro->projetosVisiveisPara($request->user())->count();

        if ($formato === 'pdf') {
            return $exportador->pdf($projetos, $quadro, "Projetos do semestre {$quadro}", $this->resumo($projetos->count(), $total, $descricao, ' · '),
                false, "{$nome}.pdf");
        }

        $comMatriculas = Gate::allows('editar_projetos');
        $linhas = [ColunasProjeto::cabecalho(comMatriculas: $comMatriculas),
            ...$projetos->map(fn (Projeto $projeto) => ColunasProjeto::linha($projeto, comMatriculas: $comMatriculas))];
        $resumo = "Projetos do semestre {$quadro}. ".$this->resumo($projetos->count(), $total, $descricao, '. ').($descricao === '' ? '.' : '');

        return $formato === 'xlsx'
            ? $exportador->xlsx($linhas, "{$nome}.xlsx", "Projetos {$quadro}", $resumo)
            : $exportador->csv($linhas, "{$nome}.csv", $resumo);
    }

    // Os concluídos do semestre no registro de software, com a busca e a etapa da tela.
    public function registro(Request $request, Quadro $quadro, string $formato, ExportadorProjetos $exportador): Response
    {
        $filtros = array_map(fn ($valor) => is_string($valor) ? $valor : null, $request->only(['q', 'etapa']));
        $projetos = $quadro->projetosVisiveisPara($request->user())->getQuery()->emRegistro()
            ->buscar($filtros['q'] ?? null)->naEtapaDoRegistro($filtros['etapa'] ?? '')
            ->ordenarPor('nome', 'asc')->with('quadro')->get();
        $descricao = ColunasProjeto::descreverFiltros($filtros);
        $total = $quadro->projetosVisiveisPara($request->user())->getQuery()->emRegistro()->count();
        $nome = "registro-{$quadro}";

        if ($formato === 'pdf') {
            return $exportador->pdf($projetos, $quadro, "Registro de software · {$quadro}", $this->resumo($projetos->count(), $total, $descricao, ' · '),
                true, "{$nome}.pdf");
        }

        $comMatriculas = Gate::allows('editar_projetos');
        $linhas = [ColunasProjeto::cabecalho(ultima: 'Etapa do registro', comMatriculas: $comMatriculas),
            ...$projetos->map(fn (Projeto $projeto) => ColunasProjeto::linha($projeto, registro: true, comMatriculas: $comMatriculas))];
        $resumo = "Registro de software {$quadro}. ".$this->resumo($projetos->count(), $total, $descricao, '. ').($descricao === '' ? '.' : '');

        return $formato === 'xlsx'
            ? $exportador->xlsx($linhas, "{$nome}.xlsx", "Registro {$quadro}", $resumo)
            : $exportador->csv($linhas, "{$nome}.csv", $resumo);
    }

    // Planilha vazia (cabeçalho + um exemplo) para preencher e importar.
    public function modelo(string $formato, ExportadorProjetos $exportador): Response
    {
        $comMatriculas = Gate::allows('editar_projetos');
        $linhas = [
            ColunasProjeto::cabecalho(comSemestre: false, comMatriculas: $comMatriculas),
            ['Sistema de reserva de salas', 'Ana Lima, João Silva', 'Prof. Paula Reis', 'Maria Souza', 'Sistemas de Informação', 'Prof. Carlos',
                ...($comMatriculas ? ['2021104455, paula.reis'] : []), 'Em andamento'],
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
}
