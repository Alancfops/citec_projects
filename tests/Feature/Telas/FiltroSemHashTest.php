<?php

namespace Tests\Feature\Telas;

use App\Livewire\BuscaProjetos;
use App\Livewire\QuadroProjetos;
use App\Models\Projeto;
use Livewire\Livewire;
use Tests\TestCase;

// Filtro "Concluídos sem hash" (14/12/2026): o balanço de quais concluídos ainda não têm hash, direto no quadro.
// Só para quem edita projetos; para os outros o valor é ignorado, como um status desconhecido.
class FiltroSemHashTest extends TestCase
{
    // 2026.2 tem dois concluídos: "Identifica foto" (ganha hash aqui) e "Frontend acessível...".
    private const SEM_HASH = 'Frontend acessível p/ mulheres: formação técnica com WCAG';

    protected function setUp(): void
    {
        parent::setUp();
        $this->projetoChamado('Identifica foto')->update(['hash' => 'a3f5c9e1d2b4']);
    }

    private function nomes(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return $this->assertSeletor($html, '#projetos-linhas a', null)->each(fn ($no) => trim($no->filter('span')->first()->text()));
    }

    private function entrarSemEditarProjetos(): void
    {
        $this->entrarComo('ana.souza@cesmac.edu.br'); // Professora de TCC: vê e exporta, não edita
    }

    private function exportarCsv(array $filtros): array
    {
        $parametros = ['quadro' => $this->quadroDoSemestre('2026.2'), 'formato' => 'csv', ...$filtros];
        $conteudo = $this->get(route('quadros.exportar', $parametros))->assertOk()->streamedContent();
        $linhas = preg_split('/\r?\n/', trim(substr($conteudo, 3)));

        return array_map(fn ($linha) => str_getcsv($linha, ';', '"', ''), $linhas);
    }

    public function test_escopo_filtra_so_concluidos_sem_hash(): void
    {
        $nomes = $this->quadroDoSemestre('2026.2')->projetos()->comStatus(Projeto::FILTRO_SEM_HASH)->pluck('nome')->all();

        $this->assertSame([self::SEM_HASH], $nomes, 'concluído com hash e não concluído sem hash ficam de fora');
    }

    public function test_quadro_filtra_pelo_valor_na_query_string(): void
    {
        $this->assertSame([self::SEM_HASH], $this->nomes('/?status=concluido_sem_hash'));
    }

    public function test_quadro_filtra_pela_propriedade_status(): void
    {
        Livewire::test(QuadroProjetos::class)->set('status', Projeto::FILTRO_SEM_HASH)
            ->assertSee(self::SEM_HASH)->assertDontSee('Identifica foto')->assertDontSee('Biomedcells 2.0');
    }

    public function test_contagem_dos_concluidos_sem_hash(): void
    {
        Livewire::test(QuadroProjetos::class)->assertViewHas('concluidosSemHash', 1);

        $this->projetoChamado(self::SEM_HASH)->update(['hash' => 'b4c6']);
        Livewire::test(QuadroProjetos::class)->assertViewHas('concluidosSemHash', 0);
    }

    public function test_contagem_nao_mexe_no_total_dos_status(): void
    {
        Livewire::test(QuadroProjetos::class)
            ->assertViewHas('contagens', fn (array $contagens) => array_keys($contagens) === Projeto::STATUS);
    }

    public function test_sem_editar_projetos_o_filtro_e_ignorado_e_a_contagem_nao_vem(): void
    {
        $this->entrarSemEditarProjetos();
        $todos = $this->nomes('/');

        $this->assertSame($todos, $this->nomes('/?status=concluido_sem_hash'));
        $this->assertContains('Identifica foto', $todos);
        Livewire::test(QuadroProjetos::class)->set('status', Projeto::FILTRO_SEM_HASH)
            ->assertViewHas('concluidosSemHash', null)->assertSee('Biomedcells 2.0');
    }

    private function radiosSemHashNoCelular(): int
    {
        $janela = $this->assertSeletor($this->get('/')->assertOk()->getContent(), '#filtros-movel', 1);

        return $janela->filter('input[type=radio][value='.Projeto::FILTRO_SEM_HASH.']')->count();
    }

    public function test_janela_do_celular_mostra_o_filtro_para_quem_edita(): void
    {
        $this->assertSame(1, $this->radiosSemHashNoCelular());
    }

    public function test_janela_do_celular_nao_mostra_o_filtro_sem_editar_projetos(): void
    {
        $this->entrarSemEditarProjetos();

        $this->assertSame(0, $this->radiosSemHashNoCelular());
    }

    public function test_exportacao_respeita_o_filtro_e_descreve_no_resumo(): void
    {
        $linhas = $this->exportarCsv(['status' => Projeto::FILTRO_SEM_HASH]);

        $this->assertSame(['Projetos do semestre 2026.2. 1 de 12 projetos. Status: Concluídos sem hash'], $linhas[0]);
        $this->assertSame([self::SEM_HASH], array_column(array_slice($linhas, 2), 1));
    }

    public function test_exportacao_sem_editar_projetos_ignora_o_filtro(): void
    {
        $this->entrarSemEditarProjetos();
        $semFiltro = $this->exportarCsv([]);

        $this->assertSame($semFiltro, $this->exportarCsv(['status' => Projeto::FILTRO_SEM_HASH]));
    }

    public function test_busca_geral_aceita_o_filtro(): void
    {
        $nomes = Livewire::test(BuscaProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('escopo', 'semestre')->set('status', Projeto::FILTRO_SEM_HASH)
            ->viewData('projetos')->pluck('nome')->all();

        $this->assertSame([self::SEM_HASH], $nomes);
    }

    public function test_busca_geral_sem_editar_projetos_ignora_o_filtro(): void
    {
        $this->entrarSemEditarProjetos();
        $busca = fn (string $status) => Livewire::test(BuscaProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('escopo', 'semestre')->set('status', $status)->viewData('projetos')->pluck('nome')->all();

        $this->assertSame($busca(''), $busca(Projeto::FILTRO_SEM_HASH));
    }
}
