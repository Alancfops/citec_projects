<?php

namespace Tests\Feature\Telas;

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

    public function test_cabecalho_tem_o_nome_do_sistema_e_a_logo_fica_no_icone_da_aba(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, 'header a', 1, '/^\s*CITEC\.\s*Gerenciador de Projetos\s*$/'); // "CITEC." só no celular
        $this->assertSeletor($html, 'head link[rel=icon][href$="logo-cesmac-citec.svg"]', 1);
        $logo = $this->assertSeletor($html, '#menu-lateral a[data-dica="Ir para o semestre vigente"]', 1);
        $this->assertSame(route('raiz'), $logo->attr('href'));
        $this->assertSame(1, $logo->filter('img[src$="logo-cesmac-citec.svg"]')->count());
    }

    public function test_abas_de_semestre_com_contagem_e_a_ativa_marcada(): void
    {
        $html = $this->pagina('/');
        $abas = $this->assertSeletor($html, 'nav[aria-label=Semestres] a', 2);
        $this->assertMatchesRegularExpression('/2026\.2.*\b12\b/s', $abas->eq(0)->text());
        $this->assertSame('page', $abas->eq(0)->attr('aria-current'));
        $this->assertMatchesRegularExpression('/2026\.1.*\b4\b/s', $abas->eq(1)->text());
        $this->assertSame(route('quadros.show', $this->quadroDoSemestre('2026.1')), $abas->eq(1)->attr('href'));
        $this->assertSeletor($html, 'nav[aria-label=Semestres] button#abrir-novo-semestre[aria-haspopup=dialog]', 1, '/Novo semestre/');
    }

    public function test_resumo_do_semestre(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, 'h1', 1, 'Semestre 2026.2');
        $this->assertSeletor($html, '#resumo-semestre', 1, '/12 projetos\s*·\s*2 concluídos/');
    }

    public function test_quadro_mostra_a_tabela_sem_as_etapas(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, '#projetos-linhas a', 12);
        $this->assertSeletor($html, '[data-etapa]', 0);
    }

    public function test_periodo_do_semestre_e_indicadores_so_nas_etapas(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, '#periodo-semestre', 1, '/Julho — Dezembro, 2026/');
        $this->assertSeletor($html, 'nav[aria-label=Caminho]', 0);
        $this->assertSeletor($html, '#indicadores-kanban', 0);

        $indicadores = $this->assertSeletor($this->pagina('/?visao=etapas'), '#indicadores-kanban', 1, '/Etapa atual.*Em revisão.*Etapa concluída/s');
        $etapas = $this->pagina('/?visao=etapas');
        $this->assertGreaterThan(strpos($etapas, 'id="filtros-linha"'), strpos($etapas, 'id="indicadores-kanban"'), 'abaixo dos filtros');
        $this->assertLessThan(strpos($etapas, 'id="kanban"'), strpos($etapas, 'id="indicadores-kanban"'), 'acima do quadro');
    }

    // --- Atalho para a busca geral (no lugar do alcance "Este semestre / Todos") ---

    public function test_busca_do_quadro_tem_o_atalho_para_todos_os_semestres(): void
    {
        $html = $this->pagina('/');
        $this->assertSeletor($html, 'fieldset#escopo', 0);
        $atalho = $this->assertSeletor($html, 'form[role=search] a#buscar-todos', 1, '/Todos os semestres/');
        $this->assertSame('buscar', $atalho->attr('wire:click.prevent'));
        $this->assertStringContainsString('painel=busca', $atalho->attr('href'));
        $this->assertSeletor($html, '#menu-lateral a[wire\:click\.prevent=buscar]', 1, '/Buscar projetos/');
    }

    // --- Modo escuro ---

    public function test_botao_de_tema_no_cabecalho_do_quadro(): void
    {
        foreach (['/', '/?painel=busca'] as $url) {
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
