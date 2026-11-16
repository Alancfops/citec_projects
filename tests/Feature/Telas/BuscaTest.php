<?php

namespace Tests\Feature\Telas;

use App\Livewire\BuscaProjetos;
use App\Livewire\QuadroProjetos;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

// Busca geral: painel sobre o quadro (?painel=busca), neste semestre ou em todos.
class BuscaTest extends TestCase
{
    private function pagina(array $parametros = []): string
    {
        $resposta = $this->get(route('raiz', ['painel' => 'busca', ...$parametros]));
        $resposta->assertOk();

        return $resposta->getContent();
    }

    private function criarLote(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');
        DB::table('projetos')->insert(array_map(fn ($n) => ['quadro_id' => $quadro->id, 'nome' => sprintf('Lote %02d', $n)], range(1, 55)));
    }

    public function test_painel_abre_sobre_o_quadro_com_campo_alcance_e_status(): void
    {
        $html = $this->pagina();
        $painel = $this->assertSeletor($html, '#painel-busca[role=dialog][aria-modal=true]', 1);
        $this->assertSame('Encontre qualquer projeto', trim($painel->filter('h2')->text()));
        $this->assertSeletor($html, 'h1', 1, 'Semestre 2026.2'); // o quadro continua atrás
        $this->assertSeletor($html, '#painel-busca form[role=search][method=get] input[name=busca][autofocus]', 1);
        $grupo = $this->assertSeletor($html, 'fieldset#escopo', 1);
        $this->assertSame('todos', $grupo->filter('input[name=busca_escopo][checked]')->attr('value'));
        $this->assertSame(['Semestre 2026.2', 'Todos os semestres'], $grupo->filter('label')->each(fn ($rotulo) => trim($rotulo->text())));
        $this->assertSeletor($html, '#painel-busca button[aria-label="Fechar busca"][x-on\:click="fechar()"]', 1);

        $this->assertSeletor($this->pagina(['painel' => '']), '#painel-busca', 0);
    }

    public function test_sem_termo_lista_os_projetos_do_alcance(): void
    {
        $this->assertSeletor($this->pagina(), '#resultados li', 16);
        $this->assertSeletor($this->pagina(['busca_escopo' => 'semestre']), '#resultados li', 12);
        $this->assertSeletor($this->pagina(), '#total-busca', 1, '16');
    }

    public function test_encontra_projetos_de_semestres_diferentes_e_mostra_o_semestre_de_cada_um(): void
    {
        $semestres = $this->assertSeletor($this->pagina(['busca' => 'a']), '#resultados li .semestre', null)->each(fn ($no) => trim($no->text()));
        $this->assertContains('2026.1', $semestres);
        $this->assertContains('2026.2', $semestres);
        $ordenados = $semestres;
        rsort($ordenados);
        $this->assertSame($ordenados, $semestres);

        $this->assertNotContains('2026.1', $this->assertSeletor($this->pagina(['busca' => 'a', 'busca_escopo' => 'semestre']), '#resultados li .semestre', null)
            ->each(fn ($no) => trim($no->text())));
    }

    public function test_busca_ignora_acento_e_caixa_e_aceita_filtro_de_status(): void
    {
        $this->assertSeletor($this->pagina(['busca' => 'INCLUSAO', 'busca_status' => 'em_andamento']), '#resultados li', 1);
        $this->assertSeletor($this->pagina(['busca' => 'inclusão', 'busca_status' => 'concluido']), '#resultados li', 0);
    }

    public function test_sem_resultado_mostra_estado_vazio_e_oferece_tirar_o_filtro_de_status(): void
    {
        $html = $this->pagina(['busca' => 'inclusão', 'busca_status' => 'concluido']);
        $this->assertSeletor($html, '#sem-resultados', 1, '/Nenhum projeto encontrado/');
        $this->assertSeletor($html, '#sem-resultados a[href="'.route('quadros.show', ['quadro' => $this->quadroDoSemestre('2026.2'), 'painel' => 'busca', 'busca' => 'inclusão']).'"]', 1, 'Buscar em todos os status');
        $this->assertSeletor($html, '#resultados', 0);
    }

    public function test_resultado_mostra_semestre_e_status_e_abre_o_projeto(): void
    {
        $projeto = $this->projetoChamado('AgilPlack');
        $html = $this->pagina(['busca' => 'agilplack', 'busca_status' => 'concluido']);
        $item = $this->assertSeletor($html, '#resultados li', 1);
        $this->assertSame(route('quadros.show', ['quadro' => $projeto->quadro, 'projeto' => $projeto->id]), $item->filter('a')->attr('href'));
        $this->assertSame("abrir({$projeto->id})", $item->filter('a')->attr('wire:click.prevent'));
        $this->assertSame('2026.1', trim($item->filter('.semestre')->text()));
        $this->assertSame('Concluído', trim($item->filter('span.bg-emerald-50')->text()));
        $this->assertMatchesRegularExpression('/Dev:\s*Lucas Pereira/', $item->text());
        $this->assertSeletor($html, 'input[type=radio][name=busca_status][value=concluido][checked]', 1);
        $this->assertSeletor($html, '#painel-busca nav[aria-label=Paginação]', 0);
    }

    public function test_abrir_projeto_deste_quadro_avisa_o_quadro_e_de_outro_vai_para_o_semestre_dele(): void
    {
        $vigente = $this->quadroDoSemestre('2026.2');
        $daqui = $vigente->projetos()->first();
        $outro = $this->projetoChamado('AgilPlack');

        Livewire::test(BuscaProjetos::class, ['quadro' => $vigente])
            ->call('abrir', $daqui->id)->assertDispatched('abrir-projeto', id: $daqui->id)->assertNoRedirect()
            ->call('abrir', $outro->id)->assertRedirect(route('quadros.show', ['quadro' => $outro->quadro_id, 'projeto' => $outro->id]));

        Livewire::withQueryParams(['painel' => 'busca'])->test(QuadroProjetos::class)
            ->dispatch('abrir-projeto', id: $daqui->id)
            ->assertSet('projeto', $daqui->id)->assertSet('painel', '');
    }

    public function test_resultado_e_paginado_com_a_busca_nos_links_e_pagina_alem_da_ultima_mostra_a_ultima(): void
    {
        $this->criarLote();
        $html = $this->pagina(['busca' => 'lote']);
        $this->assertSeletor($html, '#resultados li', 50);
        $nav = $this->assertSeletor($html, '#painel-busca nav[aria-label=Paginação]', 1);
        $this->assertMatchesRegularExpression('/Mostrando\s+1–50\s+de\s+55/', $nav->filter('p')->text());
        $this->assertSame(route('quadros.show', ['quadro' => $this->quadroDoSemestre('2026.2'), 'painel' => 'busca', 'busca' => 'lote', 'busca_pagina' => 2]),
            $nav->filter('a[rel=next]')->attr('href'));

        $this->assertSeletor($this->pagina(['busca' => 'lote', 'busca_pagina' => 9]), '#resultados li', 5);
    }

    public function test_numero_de_consultas_nao_cresce_com_o_numero_de_resultados(): void
    {
        $consultas = function (string $termo): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('raiz', ['painel' => 'busca', 'busca' => $termo]))->assertOk();

            return count(DB::getQueryLog());
        };
        $this->assertSame($consultas('agilplack'), $consultas('a'));
    }

    public function test_digitar_busca_ou_trocar_o_alcance_volta_para_a_primeira_pagina(): void
    {
        $this->criarLote();
        Livewire::withQueryParams(['busca' => 'lote', 'busca_pagina' => 2])->test(BuscaProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->set('q', 'agilplack')
            ->assertSet('page', 1)
            ->assertSee('AgilPlack')
            ->assertDontSee('Lote 01')
            ->set('page', 2)->set('escopo', 'semestre')->assertSet('page', 1);
    }

    public function test_quadro_abre_o_painel_levando_o_termo_digitado(): void
    {
        Livewire::test(QuadroProjetos::class)
            ->set('q', 'tacy')
            ->call('buscar')
            ->assertSet('painel', 'busca')
            ->assertSeeHtml('id="painel-busca"')
            ->assertSeeHtml('value="tacy"');
    }

    public function test_termo_vindo_do_quadro_vale_mais_que_o_que_sobrou_na_url(): void
    {
        Livewire::withQueryParams(['busca' => 'antigo'])->test(BuscaProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2'), 'termo' => 'tacy'])
            ->assertSet('q', 'tacy');
        Livewire::withQueryParams(['busca' => 'antigo'])->test(BuscaProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->assertSet('q', 'antigo');
    }

    public function test_endereco_antigo_da_busca_leva_ao_painel(): void
    {
        $this->get(route('projetos.index', ['q' => 'tacy', 'status' => 'concluido']))
            ->assertRedirect(route('raiz', ['painel' => 'busca', 'busca' => 'tacy', 'busca_status' => 'concluido']));
    }
}
