<?php

namespace Tests\Feature\Telas;

use App\Livewire\QuadroProjetos;
use App\Models\Projeto;
use Livewire\Livewire;
use Tests\TestCase;

// Filtro por finalidade no quadro (várias de uma vez), para mostrar só os projetos que interessam.
class FiltroFinalidadeTest extends TestCase
{
    private function nomes(string $url, string $seletor = '#projetos-linhas a'): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return $this->assertSeletor($html, $seletor, null)->each(fn ($no) => trim($no->filter('span')->first()->text()));
    }

    public function test_menu_de_finalidade_com_todas_as_opcoes_e_nao_informada(): void
    {
        $html = $this->get('/')->getContent();
        $opcoes = $this->assertSeletor($html, '#filtro-finalidade input[type=checkbox][name="finalidade[]"]', 6);
        $this->assertSame([...Projeto::FINALIDADES, 'nenhuma'], $opcoes->each(fn ($caixa) => $caixa->attr('value')));
        $this->assertSeletor($html, '#filtro-finalidade summary', 1, '/Finalidade: todas/');
        $this->assertSeletor($html, '#filtro-finalidade label', 1, '/Não informada/');
    }

    public function test_filtra_por_uma_ou_varias_finalidades(): void
    {
        $this->assertSame(['Biomedcells 2.0', 'Identifica foto', 'Sist. Gestor'], $this->nomes('/?finalidade=uso_interno'));

        $nomes = $this->nomes('/?finalidade=uso_interno,pos_graduacao');
        $this->assertCount(4, $nomes);
        $this->assertContains('Desenv. de um pacote p/ visualização da distribuição anatômica de lesões por acidente em R', $nomes);
    }

    public function test_nao_informada_mostra_os_projetos_sem_finalidade(): void
    {
        $this->assertSame(['Cosmoquinho – educação e saúde p/ todos', 'S/N'], $this->nomes('/?finalidade=nenhuma'));
    }

    public function test_valor_desconhecido_e_ignorado(): void
    {
        $this->assertCount(12, $this->nomes('/?finalidade=doutorado'));
    }

    public function test_marcar_e_desmarcar_pelo_menu(): void
    {
        $tela = Livewire::test(QuadroProjetos::class)
            ->set('finalidades', ['tcc'])
            ->assertSet('finalidade', 'tcc')
            ->assertSee('Badges p/ alunos Odont.')
            ->assertDontSee('Biomedcells 2.0');
        $this->assertSeletor($tela->html(), '#filtro-finalidade summary', 1, '/Finalidade: TCC/');

        $tela->set('finalidades', ['tcc', 'uso_interno'])->assertSet('finalidade', 'tcc,uso_interno')->assertSee('Biomedcells 2.0');
        $this->assertSeletor($tela->html(), '#filtro-finalidade summary', 1, '/Finalidade: 2 selecionadas/');

        $tela->call('limparFinalidades')->assertSet('finalidade', '')->assertSet('finalidades', []);
    }

    public function test_finalidade_vale_no_kanban_e_volta_para_a_primeira_pagina(): void
    {
        $html = $this->get('/?visao=etapas&finalidade=mestrado')->getContent();
        $this->assertSeletor($html, 'a[id^=cartao-projeto-]', 0); // AgilPlack (mestrado) é de 2026.1

        Livewire::withQueryParams(['page' => 2])->test(QuadroProjetos::class)->set('finalidades', ['tcc'])->assertSet('page', 1);
    }

    public function test_links_e_exportacao_levam_o_filtro_de_finalidade(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $html = $this->get('/?finalidade=uso_interno')->getContent();
        $this->assertStringContainsString('finalidade=uso_interno', $this->assertSeletor($html, '#projetos-linhas a', null)->first()->attr('href'));
        $exportar = $this->assertSeletor($html, '[data-aviso-exportacao] ~ a[href*="/exportar/csv"]', 1)->attr('href');
        $this->assertStringContainsString('finalidade=uso_interno', $exportar);

        $csv = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', 'finalidade' => 'uso_interno']))->streamedContent();
        $this->assertSame(5, count(preg_split('/\r?\n/', trim($csv))), 'resumo + cabeçalho + 3 projetos de uso interno');
    }

    // --- Celular: os filtros ficam numa telinha aberta pelo botão "Filtros" ---

    public function test_no_celular_um_botao_abre_a_telinha_com_status_e_finalidade(): void
    {
        $html = $this->get('/?status=concluido&finalidade=tcc')->getContent();
        $botao = $this->assertSeletor($html, 'button#abrir-filtros', 1, '/Filtros/');
        $this->assertStringContainsString('md:hidden', $botao->attr('class'));
        $this->assertSeletor($html, '#abrir-filtros .quantidade', 1, '2'); // status + 1 finalidade

        $telinha = $this->assertSeletor($html, '#filtros-movel[role=dialog]', 1);
        $this->assertSame(5, $telinha->filter('input[type=radio][name=status_movel]')->count());
        $this->assertSame('concluido', $telinha->filter('input[name=status_movel][checked]')->attr('value'));
        $this->assertSame(6, $telinha->filter('input[type=checkbox][name="finalidade_movel[]"]')->count());
        $this->assertSame(1, $telinha->filter('button')->reduce(fn ($b) => str_contains($b->text(), 'Ver projetos'))->count());

        // Os filtros em linha continuam no computador (escondidos no celular).
        $this->assertStringContainsString('hidden md:flex', $this->assertSeletor($html, '#filtros-linha', 1)->attr('class'));
    }
}
