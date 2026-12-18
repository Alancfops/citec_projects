<?php

namespace App\Support;

use App\Models\Projeto;
use App\Models\Quadro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// Números do Painel de dados. Cada bloco é uma consulta agrupada no banco; só o
// semestre filtrado ($quadro, null = todos) muda o que entra, menos "por semestre" e a taxa, que são de todos.
class NumerosDoPainel
{
    public const NAO_INFORMADA = 'Não informada';

    private const AREAS_NO_GRAFICO = 6;

    // Ordem dos gráficos (a mesma da prévia aprovada), diferente da ordem de Projeto::STATUS.
    private const ORDEM_STATUS = ['em_andamento', 'concluido', 'nao_finalizado', 'nao_iniciado'];

    /** @param Collection<int, Quadro> $quadros com projetos_count e concluidos_count, em ordem cronológica */
    public function __construct(public readonly ?Quadro $quadro, public readonly Collection $quadros) {}

    // O filtro de semestre da tela e da exportação (?semestre=<id do quadro>): vazio, inexistente ou
    // adulterado (lista, texto) = todos os semestres.
    public static function doFiltro(mixed $semestre): self
    {
        $quadros = Quadro::orderBy('semestre')
            ->withCount(['projetos', 'projetos as concluidos_count' => fn ($projetos) => $projetos->where('projetos.status', 'concluido')])
            ->get();
        $filtrado = (is_string($semestre) || is_int($semestre)) && ctype_digit((string) $semestre) ? $quadros->firstWhere('id', (int) $semestre) : null;

        return new self($filtrado, $quadros);
    }

    public function todos(): array
    {
        $status = $this->porStatus();
        $total = array_sum(array_column($status, 'total'));
        $concluidos = array_column($status, 'total', 'chave')['concluido'];
        $porSemestre = $this->porSemestre();
        // O vigente ainda está em curso: sai da taxa (só se estiver no gráfico, para a nota fazer sentido).
        $vigente = in_array($atual = Quadro::semestrePara(Carbon::today()), array_column($porSemestre, 'semestre'), true) ? $atual : null;

        return [
            'total' => $total,
            'semestres' => $this->quadro ? 1 : count($porSemestre),
            'status' => $status,
            'concluidos' => $concluidos,
            'percentualConcluidos' => self::percentual($concluidos, $total),
            'areas' => $this->areas(),
            'finalidades' => $this->finalidades(),
            'porSemestre' => $porSemestre,
            'taxaConclusao' => array_values(array_map(
                fn (array $linha) => ['semestre' => $linha['semestre'], 'percentual' => self::percentual($linha['concluidos'], $linha['total'])],
                array_filter($porSemestre, fn (array $linha) => $linha['semestre'] !== $vigente))),
            'semestreForaDaTaxa' => $vigente,
            'notaTaxa' => $vigente === null ? null : self::notaTaxa($vigente),
        ];
    }

    // Texto pronto da nota sob a taxa de conclusão (tela e exportação): o semestre .1 acaba em 30/06, o .2 em 31/12.
    private static function notaTaxa(string $semestre): string
    {
        $fim = str_ends_with($semestre, '.1') ? '30/06' : '31/12';

        return "O {$semestre} ainda está em andamento e entra no gráfico quando acabar, em {$fim}.";
    }

    private function projetos(): Builder
    {
        return Projeto::query()->when($this->quadro, fn (Builder $query) => $query->where('projetos.quadro_id', $this->quadro->id));
    }

    private function contarPor(Builder $query, string $expressao): Collection
    {
        return $query->toBase()->selectRaw("{$expressao} AS chave, count(*) AS total")->groupByRaw($expressao)->pluck('total', 'chave');
    }

    private function porStatus(): array
    {
        $contagens = $this->contarPor($this->projetos(), 'projetos.status');

        return array_map(fn (string $status) => [
            'chave' => $status, 'rotulo' => Projeto::ROTULOS_STATUS[$status], 'total' => (int) ($contagens[$status] ?? 0),
        ], self::ORDEM_STATUS);
    }

    // O banco agrupa pelo texto sem espaços nas pontas; aqui juntam-se os que só mudam na caixa (MPPS e mpps),
    // com o rótulo mais frequente do grupo (empate: o primeiro em ordem alfabética).
    private function areas(): array
    {
        $grupos = $this->contarPor($this->projetos(), "coalesce(nullif(trim(projetos.curso_setor_solicitante), ''), '".self::NAO_INFORMADA."')")
            ->map(fn ($total, $rotulo) => ['rotulo' => (string) $rotulo, 'total' => (int) $total])
            ->sortBy([['total', 'desc'], fn ($a, $b) => strcmp($a['rotulo'], $b['rotulo'])])
            ->groupBy(fn (array $linha) => mb_strtolower($linha['rotulo']))
            ->map(fn (Collection $variantes) => ['rotulo' => $variantes->first()['rotulo'], 'total' => $variantes->sum('total'), 'outros' => false])
            ->sortBy([['total', 'desc'], fn ($a, $b) => strcmp(mb_strtolower($a['rotulo']), mb_strtolower($b['rotulo']))])
            ->values();

        $resto = $grupos->slice(self::AREAS_NO_GRAFICO);
        $areas = $grupos->take(self::AREAS_NO_GRAFICO)->all();
        if ($resto->isNotEmpty()) {
            $areas[] = ['rotulo' => "Outros ({$resto->count()} ".($resto->count() === 1 ? 'área' : 'áreas').')', 'total' => $resto->sum('total'), 'outros' => true];
        }

        return $areas;
    }

    private function finalidades(): array
    {
        $contagens = $this->contarPor($this->projetos(), 'projetos.finalidade');
        $rotulos = [...Projeto::ROTULOS_FINALIDADE, Projeto::FILTRO_SEM_FINALIDADE => self::NAO_INFORMADA];

        return array_map(fn (string $chave) => [
            'chave' => $chave, 'rotulo' => $rotulos[$chave],
            'total' => (int) ($chave === Projeto::FILTRO_SEM_FINALIDADE ? ($contagens[''] ?? 0) : ($contagens[$chave] ?? 0)),
        ], array_keys($rotulos));
    }

    // Semestres com algum projeto (um semestre futuro criado antes da hora, ainda vazio, fica de fora).
    private function porSemestre(): array
    {
        return $this->quadros->filter(fn (Quadro $quadro) => $quadro->projetos_count > 0)->map(fn (Quadro $quadro) => [
            'semestre' => $quadro->semestre, 'total' => (int) $quadro->projetos_count, 'concluidos' => (int) $quadro->concluidos_count,
        ])->values()->all();
    }

    private static function percentual(int $parte, int $total): int
    {
        return $total > 0 ? (int) round($parte * 100 / $total) : 0;
    }
}
