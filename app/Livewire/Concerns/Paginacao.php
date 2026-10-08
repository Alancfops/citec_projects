<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

// Paginação por offset, 50 por página. O componente declara `#[Url(except: 1)] public $page = 1;`.
// Os links são montados sobre o caminho e os parâmetros informados — não sobre a URL da requisição
// atual, que numa atualização do Livewire é a do endpoint dele.
trait Paginacao
{
    protected int $porPagina = 50;

    // Nome do parâmetro da página nos links e do evento depois da troca (a busca, no painel sobre o
    // quadro, usa os seus para não mexer na tabela de trás).
    protected function nomeDaPagina(): string
    {
        return 'page';
    }

    protected function eventoDaPagina(): string
    {
        return 'pagina-trocada';
    }

    // Página além da última (link antigo, filtro que encolheu o resultado) mostra a última; inválida mostra a primeira.
    protected function paginar(Builder $consulta, string $caminho, array $parametros): LengthAwarePaginator
    {
        $total = (clone $consulta)->toBase()->getCountForPagination();
        $ultima = max(1, (int) ceil($total / $this->porPagina));
        $pagina = filter_var($this->page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $this->page = min($pagina, $ultima);

        $itens = $total > 0 ? $consulta->forPage($this->page, $this->porPagina)->get() : collect();

        return new LengthAwarePaginator($itens, $total, $this->porPagina, $this->page, ['path' => $caminho, 'query' => $parametros, 'pageName' => $this->nomeDaPagina()]);
    }

    public function irParaPagina(int $pagina): void
    {
        $this->page = max(1, $pagina);
        // A lista rola e recebe o foco (o link clicado some com a troca de página).
        $this->dispatch($this->eventoDaPagina());
    }
}
