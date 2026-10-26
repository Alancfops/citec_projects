<?php

namespace Tests\Feature\Telas;

use App\Livewire\QuadroProjetos;
use App\Models\Quadro;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class QuadroTest extends TestCase
{
    // 12 projetos dos dados de exemplo + 45 = 57 no quadro 2026.2: página 1 com 50, página 2 com 7 ("Zz 39".."Zz 45").
    private function encherQuadro(int $quantidade = 45): Quadro
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        DB::table('projetos')->insert(array_map(fn ($n) => ['quadro_id' => $quadro->id, 'nome' => sprintf('Zz %02d', $n)], range(1, $quantidade)));

        return $quadro;
    }

    private function pagina(string $url): string
    {
        $resposta = $this->get($url);
        $resposta->assertOk();

        return $resposta->getContent();
    }

    public function test_raiz_mostra_o_quadro_vigente(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, 'nav[aria-label=Semestres] a[aria-current=page]', 1, '/2026\.2/');
        $this->assertSeletor($html, '#projetos-linhas a', texto: '/Identifica foto/');
        $this->assertSeletor($html, '#projetos-linhas a', 0, '/AgilPlack/');
    }

    public function test_raiz_cria_o_quadro_do_semestre_atual_quando_nao_existe_nenhum(): void
    {
        $this->apagarTudo();
        $this->travelTo(Carbon::create(2026, 9, 24));
        $html = $this->pagina('/');
        $this->assertSeletor($html, 'nav[aria-label=Semestres] a[aria-current=page]', 1, '/2026\.2/');
        $this->assertSeletor($html, '#vazio', texto: '/Nenhum projeto neste semestre/');
    }

    public function test_quadro_antigo_mostra_aviso_com_link_para_o_vigente(): void
    {
        $html = $this->pagina(route('quadros.show', $this->quadroDoSemestre('2026.1')));
        $this->assertSeletor($html, 'p', texto: '/que já passou/');
        $this->assertSeletor($html, 'p a[href="'.route('raiz').'"]', 1, 'Ir para o vigente');
        $this->assertSeletor($html, '#projetos-linhas a', texto: '/AgilPlack/');
    }

    public function test_quadro_inexistente_responde_404(): void
    {
        $this->get('/quadros/999')->assertNotFound();
    }

    public function test_filtra_por_status_e_marca_o_filtro_ativo(): void
    {
        $html = $this->pagina('/?status=concluido');
        $this->assertSeletor($html, '#projetos-linhas a', texto: '/Identifica foto/');
        $this->assertSeletor($html, '#projetos-linhas a', 0, '/Sist\. Gestor/');
        $this->assertSeletor($html, 'input[type=radio][name=status][value=concluido][checked]', 1);
    }

    public function test_busca_por_texto_sem_acento(): void
    {
        $html = $this->pagina('/?q=inclusao');
        $this->assertSeletor($html, '#projetos-linhas a', 1);
        $this->assertSeletor($html, '#projetos-linhas a', 1, '/Inclusão digital/');
    }

    public function test_busca_sem_resultado_mostra_estado_vazio_com_limpar_filtros(): void
    {
        $html = $this->pagina('/?q=%25');
        $this->assertSeletor($html, '#vazio', texto: '/Nenhum projeto encontrado/');
        $this->assertSeletor($html, '#vazio a', 1, 'Limpar filtros');
    }

    public function test_ordena_por_nome_desc(): void
    {
        $html = $this->pagina('/?sort=nome&dir=desc');
        $this->assertLessThan(strpos($html, 'Badges p/ alunos'), strpos($html, 'Software p/ avaliação'));
        $this->assertSeletor($html, '[aria-sort=descending]', 1, '/Nome do projeto/');
    }

    public function test_sort_e_dir_arbitrarios_nao_quebram(): void
    {
        $this->get('/?sort=%3B+drop+table&dir=xyz')->assertOk();
        $this->get('/?sort=%3B+drop+table&dir=xyz')->assertOk();
    }

    public function test_contadores_contam_o_quadro_inteiro_nao_so_o_resultado_filtrado(): void
    {
        $html = $this->pagina('/?status=concluido&q=foto');
        $this->assertSeletor($html, '#contador_todos', 1, (string) $this->quadroDoSemestre('2026.2')->projetos()->count());
        $this->assertSeletor($html, '#contador_em_andamento', 1, '4');
    }

    public function test_linha_abre_o_painel_e_mantem_busca_filtro_e_ordenacao_no_link(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        $html = $this->pagina('/?q=Identifica');
        $link = $this->assertSeletor($html, "a#linha-projeto-{$projeto->id}", 1);
        $this->assertSame("abrir({$projeto->id})", $link->attr('wire:click.prevent'));
        $this->assertStringContainsString('q=Identifica', $link->attr('href'));
        $this->assertStringContainsString("projeto={$projeto->id}", $link->attr('href'));
    }

    public function test_dev_vazio_aparece_como_traco(): void
    {
        $this->assertSeletor($this->pagina('/?q=Badges'), '#projetos-linhas a span', texto: '—');
    }

    // --- Novo semestre ---

    // O semestre criado antes da hora abre na hora, mas a raiz continua no vigente da data.
    public function test_novo_semestre_cria_o_proximo_quadro_e_abre_ele(): void
    {
        $this->post(route('quadros.store'), ['semestre' => '2027.1'])->assertRedirect(route('quadros.show', $this->quadroDoSemestre('2027.1')));
        $html = $this->pagina(route('quadros.show', $this->quadroDoSemestre('2027.1'), false));
        $this->assertSeletor($html, 'nav[aria-label=Semestres] a[aria-current=page]', 1, '/2027\.1/');
        $this->assertSeletor($html, '#vazio', texto: '/Nenhum projeto neste semestre/');
        $this->assertSeletor($html, '[role=status]', texto: '/Quadro 2027\.1 criado/');
        $this->assertTrue($this->quadroDoSemestre('2026.2')->projetos()->exists(), 'histórico preservado');
        $this->assertSeletor($this->pagina('/'), 'h1', 1, 'Semestre 2026.2');
    }

    public function test_janela_de_novo_semestre_oferece_o_proximo_com_o_periodo(): void
    {
        $form = $this->assertSeletor($this->pagina('/'), 'form#novo-semestre[role=dialog][action="'.route('quadros.store').'"][method=post]', 1);
        $this->assertSame('2027.1', $form->filter('input[name=semestre][readonly]')->attr('value'));
        $this->assertSame('Janeiro — Junho, 2027', $form->filter('#novo-semestre-periodo')->attr('value'));
        $this->assertSame(1, $form->filter('button[type=submit]')->reduce(fn ($botao) => str_contains($botao->text(), 'Criar semestre 2027.1'))->count());
    }

    public function test_duplo_clique_nao_cria_semestre_a_mais(): void
    {
        $this->post(route('quadros.store'), ['semestre' => '2027.1']);
        $this->post(route('quadros.store'), ['semestre' => '2027.1'])
            ->assertRedirect(route('raiz'))
            ->assertSessionHas('alerta', 'O próximo semestre é 2027.2. Atualize a página e tente de novo.');
        $this->assertSame(['2027.1', '2026.2', '2026.1'], Quadro::recentesPrimeiro()->pluck('semestre')->all());
        $this->assertSeletor($this->pagina('/'), '[role=alert]', texto: '/O próximo semestre é 2027\.2/');
    }

    public function test_semestre_fora_de_sequencia_e_recusado(): void
    {
        $this->post(route('quadros.store'), ['semestre' => '2030.1']);
        $this->assertSame(['2026.2', '2026.1'], Quadro::recentesPrimeiro()->pluck('semestre')->all());
    }

    // --- Paginação ---

    public function test_quadro_pagina_a_tabela_com_50_projetos_por_pagina(): void
    {
        $this->encherQuadro();
        $this->assertSeletor($this->pagina('/'), '#projetos-linhas a', 50);
        $html = $this->pagina('/?page=2');
        $this->assertSeletor($html, '#projetos-linhas a', 7);
        $this->assertSeletor($html, '#projetos-linhas a', 1, '/Zz 45/');
    }

    public function test_pagina_alem_da_ultima_mostra_a_ultima_e_invalida_mostra_a_primeira(): void
    {
        $this->encherQuadro();
        $html = $this->pagina('/?page=99');
        $this->assertSeletor($html, '#projetos-linhas a', 7);
        $this->assertSeletor($html, 'nav[aria-label=Paginação] [aria-current=page]', 1, '/2/');

        $html = $this->pagina('/?page=abc');
        $this->assertSeletor($html, '#projetos-linhas a', 50);
    }

    public function test_quadro_sem_projetos_pagina_sem_erro(): void
    {
        $this->apagarTudo();
        $this->travelTo(Carbon::create(2026, 9, 24));
        $this->get('/?page=3')->assertOk();
    }

    public function test_contadores_continuam_do_quadro_inteiro_com_paginacao(): void
    {
        $this->encherQuadro();
        $this->assertSeletor($this->pagina('/?page=2'), '#contador_todos', 1, '57');
    }

    public function test_links_de_pagina_mantem_busca_filtro_e_ordenacao_e_apontam_para_o_quadro(): void
    {
        $quadro = $this->encherQuadro(60); // 60 "Zz", todos não iniciados: duas páginas mesmo filtrando
        $html = $this->pagina('/?q=zz&sort=nome&dir=desc&status=nao_iniciado');
        $href = $this->assertSeletor($html, 'nav[aria-label=Paginação] a[rel=next]', 1)->attr('href');
        $this->assertStringStartsWith(route('quadros.show', $quadro).'?', $href);
        parse_str(parse_url($href, PHP_URL_QUERY), $parametros);
        $this->assertEquals(['q' => 'zz', 'sort' => 'nome', 'dir' => 'desc', 'status' => 'nao_iniciado', 'page' => '2'], $parametros);
    }

    public function test_link_da_linha_mantem_a_pagina_atual(): void
    {
        $this->encherQuadro();
        $this->assertSeletor($this->pagina('/?page=2'), '#projetos-linhas a[href*="page=2"]', 7);
    }

    public function test_tabela_com_uma_pagina_so_nao_mostra_a_paginacao(): void
    {
        $this->assertSeletor($this->pagina('/'), 'nav[aria-label=Paginação]', 0);
    }

    public function test_paginacao_mostra_o_intervalo_e_os_links(): void
    {
        $quadro = $this->encherQuadro();
        $nav = $this->assertSeletor($this->pagina('/'), 'nav[aria-label=Paginação]', 1);
        $this->assertMatchesRegularExpression('/Mostrando\s+1–50\s+de\s+57/', $nav->filter('p')->text());
        $this->assertSame('Anterior', trim($nav->filter('span[aria-disabled=true]')->text()));
        $proxima = $nav->filter('a[rel=next]');
        $this->assertSame('Próxima', trim($proxima->text()));
        $this->assertSame('irParaPagina(2)', $proxima->attr('wire:click.prevent'));

        $nav = $this->assertSeletor($this->pagina('/?page=2'), 'nav[aria-label=Paginação]', 1);
        $this->assertMatchesRegularExpression('/Mostrando\s+51–57\s+de\s+57/', $nav->filter('p')->text());
        $this->assertSame('Anterior', trim($nav->filter('a[rel=prev]')->text()));
        $this->assertSame('Próxima', trim($nav->filter('span[aria-disabled=true]')->text()));
    }

    // --- Interações (Livewire) ---

    public function test_digitar_na_busca_filtra_e_volta_para_a_primeira_pagina(): void
    {
        $this->encherQuadro();
        Livewire::withQueryParams(['page' => 2])->test(QuadroProjetos::class)
            ->set('q', 'inclusao')
            ->assertSet('page', 1)
            ->assertSee('Inclusão digital')
            ->assertDontSee('Identifica foto');
    }

    public function test_trocar_status_filtra(): void
    {
        Livewire::test(QuadroProjetos::class)
            ->set('status', 'nao_finalizado')
            ->assertSee('Sist. Gestor')
            ->assertDontSee('Identifica foto');
    }

    public function test_ordenar_alterna_a_direcao_e_volta_para_a_primeira_pagina(): void
    {
        Livewire::withQueryParams(['page' => 2])->test(QuadroProjetos::class)
            ->call('ordenar', 'nome')->assertSet('sort', 'nome')->assertSet('dir', 'desc')->assertSet('page', 1)
            ->call('ordenar', 'nome')->assertSet('dir', 'asc')
            ->call('ordenar', 'status')->assertSet('sort', 'status')->assertSet('dir', 'asc')
            ->call('ordenar', '; drop')->assertSet('sort', 'status');
    }

    public function test_ir_para_pagina(): void
    {
        $this->encherQuadro();
        Livewire::test(QuadroProjetos::class)
            ->call('irParaPagina', 2)
            ->assertSet('page', 2)
            ->assertSee('Zz 45')
            ->assertDispatched('pagina-trocada');
    }

    public function test_abrir_e_fechar_o_painel_do_projeto(): void
    {
        $projeto = $this->projetoChamado('Identifica foto');
        Livewire::test(QuadroProjetos::class)
            ->call('abrir', $projeto->id)
            ->assertSet('projeto', $projeto->id)
            ->assertSeeHtml('aria-labelledby="painel-titulo"')
            ->assertSee('Todas as etapas concluídas')
            ->call('fecharPainel')
            ->assertSet('projeto', null)
            ->assertDontSeeHtml('aria-labelledby="painel-titulo"');
    }

    public function test_projeto_de_outro_quadro_nao_abre_no_painel(): void
    {
        Livewire::test(QuadroProjetos::class)
            ->call('abrir', $this->projetoChamado('AgilPlack')->id)
            ->assertSet('projeto', null)
            ->assertDontSeeHtml('aria-labelledby="painel-titulo"');
    }

    public function test_contagem_de_consultas_nao_cresce_com_o_numero_de_linhas(): void
    {
        $consultas = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/')->assertOk();

            return count(DB::getQueryLog());
        };
        $antes = $consultas();
        $this->encherQuadro();
        $this->assertSame($antes, $consultas());
    }
}
