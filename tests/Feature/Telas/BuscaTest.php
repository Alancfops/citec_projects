<?php

namespace Tests\Feature\Telas;

use App\Livewire\BuscaProjetos;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

// Busca de projetos em todos os semestres: /projetos.
class BuscaTest extends TestCase
{
    private function pagina(array $parametros = []): string
    {
        $resposta = $this->get(route('projetos.index', $parametros));
        $resposta->assertOk();

        return $resposta->getContent();
    }

    private function criarLote(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');
        DB::table('projetos')->insert(array_map(fn ($n) => ['quadro_id' => $quadro->id, 'nome' => sprintf('Lote %02d', $n)], range(1, 55)));
    }

    public function test_sem_termo_nao_lista_nada_e_mostra_o_convite_para_buscar(): void
    {
        $html = $this->pagina();
        $this->assertSeletor($html, '#resultados li', 0);
        $this->assertSeletor($html, 'h1', 1, 'Buscar em todos os semestres');
        $this->assertSeletor($html, '#busca-vazia', 1, '/Digite um termo para buscar em todos os semestres/');
        $this->assertSeletor($html, 'form[role=search][method=get] input[name=q][autofocus]', 1);
        $this->assertSeletor($html, 'a[href="'.route('raiz').'"]', 1, 'Voltar ao quadro');

        $this->assertSeletor($this->pagina(['q' => '   ', 'status' => 'concluido']), '#busca-vazia', 1);
    }

    public function test_encontra_projetos_de_semestres_diferentes_e_mostra_o_semestre_de_cada_um(): void
    {
        $semestres = $this->assertSeletor($this->pagina(['q' => 'a']), '#resultados li .semestre', null)->each(fn ($no) => trim($no->text()));
        $this->assertContains('2026.1', $semestres);
        $this->assertContains('2026.2', $semestres);
        $ordenados = $semestres;
        rsort($ordenados);
        $this->assertSame($ordenados, $semestres);
    }

    public function test_busca_ignora_acento_e_caixa_e_aceita_filtro_de_status(): void
    {
        $this->assertSeletor($this->pagina(['q' => 'INCLUSAO', 'status' => 'em_andamento']), '#resultados li', 1);
        $this->assertSeletor($this->pagina(['q' => 'inclusão', 'status' => 'concluido']), '#resultados li', 0);
    }

    public function test_sem_resultado_mostra_estado_vazio_e_oferece_tirar_o_filtro_de_status(): void
    {
        $html = $this->pagina(['q' => 'inclusão', 'status' => 'concluido']);
        $this->assertSeletor($html, '#sem-resultados', 1, '/Nenhum projeto encontrado para “inclusão”/');
        $this->assertSeletor($html, '#sem-resultados a[href="'.route('projetos.index', ['q' => 'inclusão']).'"]', 1, 'Buscar em todos os status');
        $this->assertSeletor($html, '#resultados', 0);
    }

    public function test_resultado_mostra_semestre_e_status_e_abre_a_pagina_do_projeto(): void
    {
        $projeto = $this->projetoChamado('AgilPlack');
        $html = $this->pagina(['q' => 'agilplack', 'status' => 'concluido']);
        $item = $this->assertSeletor($html, '#resultados li', 1);
        $this->assertSame(route('quadros.show', ['quadro' => $projeto->quadro, 'projeto' => $projeto->id]), $item->filter('a')->attr('href'));
        $this->assertSame('2026.1', trim($item->filter('.semestre')->text()));
        $this->assertSame('Concluído', trim($item->filter('span.bg-green-50')->text()));
        $this->assertMatchesRegularExpression('/Dev:\s*Lucas Pereira/', $item->text());
        $this->assertSeletor($html, 'input[type=radio][name=status][value=concluido][checked]', 1);
        $this->assertSeletor($html, 'nav[aria-label=Paginação]', 0);
    }

    public function test_resultado_e_paginado_com_a_busca_nos_links_e_pagina_alem_da_ultima_mostra_a_ultima(): void
    {
        $this->criarLote();
        $html = $this->pagina(['q' => 'lote']);
        $this->assertSeletor($html, '#resultados li', 50);
        $nav = $this->assertSeletor($html, 'nav[aria-label=Paginação]', 1);
        $this->assertMatchesRegularExpression('/Mostrando\s+1–50\s+de\s+55/', $nav->filter('p')->text());
        $this->assertSame(route('projetos.index', ['q' => 'lote', 'page' => 2]), $nav->filter('a[rel=next]')->attr('href'));

        $this->assertSeletor($this->pagina(['q' => 'lote', 'page' => 9]), '#resultados li', 5);
    }

    public function test_numero_de_consultas_nao_cresce_com_o_numero_de_resultados(): void
    {
        $consultas = function (string $termo): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('projetos.index', ['q' => $termo]))->assertOk();

            return count(DB::getQueryLog());
        };
        $this->assertSame($consultas('agilplack'), $consultas('a'));
    }

    public function test_digitar_busca_e_volta_para_a_primeira_pagina(): void
    {
        $this->criarLote();
        Livewire::withQueryParams(['q' => 'lote', 'page' => 2])->test(BuscaProjetos::class)
            ->set('q', 'agilplack')
            ->assertSet('page', 1)
            ->assertSee('AgilPlack')
            ->assertDontSee('Lote 01');
    }
}
