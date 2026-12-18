<?php

namespace Tests\Feature\Telas;

use App\Livewire\BuscaProjetos;
use App\Livewire\QuadroProjetos;
use App\Models\Quadro;
use Livewire\Livewire;
use Tests\TestCase;

// Ordenar por nome segue o título que as telas mostram: o nome do app quando existe, senão o nome
// (sem acento e sem caixa). Vale na tabela, no kanban, na busca geral e na exportação.
class OrdemPeloTituloTest extends TestCase
{
    private Quadro $quadro;

    // Pelo nome, "Zz Ordem Alfa" seria o último; pelo título ("Ábaco Ordem"), é o primeiro.
    private const ORDEM_PELO_TITULO = ['Zz Ordem Alfa', 'Ordem Beta', 'Ordem Gama'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->quadro = $this->quadroDoSemestre('2026.2');
        $this->quadro->projetos()->create(['nome' => 'Ordem Gama', 'nome_app' => '']);
        $this->quadro->projetos()->create(['nome' => 'Zz Ordem Alfa', 'nome_app' => 'Ábaco Ordem']);
        $this->quadro->projetos()->create(['nome' => 'Ordem Beta']);
    }

    private function nomes(iterable $projetos): array
    {
        return collect($projetos)->pluck('nome')->values()->all();
    }

    public function test_filtro_do_modelo_ordena_pelo_titulo_nos_dois_sentidos(): void
    {
        $consulta = fn (string $dir) => $this->quadro->projetos()->getQuery()->filtrar('ordem', null, 'nome', $dir)->get();

        $this->assertSame(self::ORDEM_PELO_TITULO, $this->nomes($consulta('asc')));
        $this->assertSame(array_reverse(self::ORDEM_PELO_TITULO), $this->nomes($consulta('desc')));
    }

    public function test_tabela_do_quadro_ordena_pelo_titulo(): void
    {
        $projetos = Livewire::test(QuadroProjetos::class)->set('q', 'ordem')->set('sort', 'nome')->set('dir', 'asc')->viewData('projetos');

        $this->assertSame(self::ORDEM_PELO_TITULO, $this->nomes($projetos->items()));
    }

    public function test_kanban_ordena_pelo_titulo_dentro_da_coluna(): void
    {
        $colunas = Livewire::test(QuadroProjetos::class)->set('visao', 'etapas')->set('q', 'ordem')->viewData('colunas');
        $projetos = collect($colunas)->flatMap(fn ($coluna) => $coluna['projetos']);

        $this->assertSame(self::ORDEM_PELO_TITULO, $this->nomes($projetos));
    }

    public function test_busca_geral_ordena_pelo_titulo(): void
    {
        $projetos = Livewire::test(BuscaProjetos::class, ['quadro' => $this->quadro])->set('q', 'ordem')->viewData('projetos');

        $this->assertSame(self::ORDEM_PELO_TITULO, $this->nomes($projetos->items()));
    }

    public function test_exportacao_segue_a_ordem_da_tela(): void
    {
        $csv = $this->get(route('quadros.exportar', ['quadro' => $this->quadro, 'formato' => 'csv', 'q' => 'ordem', 'sort' => 'nome', 'dir' => 'desc']))
            ->streamedContent();
        $linhas = array_map(fn ($linha) => str_getcsv($linha, ';', '"', ''), preg_split('/\r?\n/', trim(substr($csv, 3))));

        $this->assertSame(array_reverse(self::ORDEM_PELO_TITULO), array_column(array_slice($linhas, 2), 1));
    }

    public function test_busca_de_texto_do_quadro_acha_pelo_nome_do_app(): void
    {
        $this->assertSame(['Zz Ordem Alfa'], $this->nomes($this->quadro->projetos()->getQuery()->buscar('abaco')->get()));
    }
}
