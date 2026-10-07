<?php

namespace Tests\Feature\Telas;

use App\Livewire\BuscaProjetos;
use App\Livewire\QuadroProjetos;
use Livewire\Livewire;
use Tests\TestCase;

// Faixa da CITEC com as abas de semestre, o resumo do semestre e o alcance da busca.
class CabecalhoTest extends TestCase
{
    private function pagina(string $url): string
    {
        $resposta = $this->get($url);
        $resposta->assertOk();

        return $resposta->getContent();
    }

    public function test_cabecalho_tem_a_logo_e_o_nome_da_citec(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, 'header img[src$="logo-cesmac-citec.png"]', 1);
        $this->assertSeletor($html, 'header', texto: '/CITEC/');
    }

    public function test_abas_de_semestre_com_contagem_e_a_ativa_marcada(): void
    {
        $html = $this->pagina('/');
        $abas = $this->assertSeletor($html, 'nav[aria-label=Semestres] a', 2);
        $this->assertMatchesRegularExpression('/2026\.2.*\b12\b/s', $abas->eq(0)->text());
        $this->assertSame('page', $abas->eq(0)->attr('aria-current'));
        $this->assertMatchesRegularExpression('/2026\.1.*\b4\b/s', $abas->eq(1)->text());
        $this->assertSame(route('quadros.show', $this->quadroDoSemestre('2026.1')), $abas->eq(1)->attr('href'));
        $this->assertSeletor($html, 'nav[aria-label=Semestres] form button', 1, '/Novo semestre/');
    }

    public function test_resumo_do_semestre(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, 'h1', 1, 'Semestre 2026.2');
        $this->assertSeletor($html, '#resumo-semestre', 1, '/12 projetos, 2 concluídos/');
    }

    public function test_quadro_mostra_a_tabela_sem_as_etapas(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, '#projetos-linhas a', 12);
        $this->assertSeletor($html, '[data-etapa]', 0);
    }

    // --- Alcance da busca (no lugar do link "Buscar em todos os semestres") ---

    public function test_busca_do_quadro_tem_o_alcance_neste_semestre(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, 'a', 0, '/Buscar em todos os semestres/');
        $grupo = $this->assertSeletor($html, 'fieldset#escopo', 1);
        $this->assertSame('Onde buscar', trim($grupo->filter('legend')->text()));
        $this->assertSame('semestre', $grupo->filter('input[type=radio][name=escopo][checked]')->attr('value'));
        $this->assertSame(['Este semestre', 'Todos'], $grupo->filter('label')->each(fn ($rotulo) => trim($rotulo->text())));
    }

    public function test_trocar_o_alcance_para_todos_leva_a_busca_geral_com_o_termo(): void
    {
        Livewire::test(QuadroProjetos::class)
            ->set('q', 'tacy')
            ->set('escopo', 'todos')
            ->assertRedirect(route('projetos.index', ['q' => 'tacy']));
    }

    public function test_na_busca_geral_o_alcance_volta_para_o_semestre_vigente_com_o_termo(): void
    {
        $html = $this->pagina(route('projetos.index', ['q' => 'tacy']));
        $this->assertSame('todos', $this->assertSeletor($html, 'fieldset#escopo input[name=escopo][checked]', 1)->attr('value'));

        Livewire::withQueryParams(['q' => 'tacy'])->test(BuscaProjetos::class)
            ->set('escopo', 'semestre')
            ->assertRedirect(route('raiz', ['q' => 'tacy']));
    }

    // --- Modo escuro ---

    public function test_botao_de_tema_no_cabecalho_do_quadro_e_da_busca(): void
    {
        foreach (['/', route('projetos.index')] as $url) {
            $botao = $this->assertSeletor($this->pagina($url), 'header button#alternar-tema', 1);
            $this->assertSame('false', $botao->attr('aria-pressed'));
            $this->assertSame('Modo escuro', $botao->attr('aria-label'));
            $this->assertNotNull($botao->attr('x-on:click'));
        }
    }

    public function test_tema_e_aplicado_antes_de_desenhar_a_pagina(): void
    {
        $html = $this->pagina('/');
        $script = $this->assertSeletor($html, 'head script[data-tema]', 1)->text();
        $this->assertStringContainsString("localStorage.getItem('tema')", $script);
        $this->assertStringContainsString('prefers-color-scheme: dark', $script);
        $this->assertLessThan(strpos($html, '<link rel="stylesheet"'), strpos($html, 'data-tema'), 'antes do CSS, para não piscar');
    }
}
