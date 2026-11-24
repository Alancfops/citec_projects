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
        $opcoes = $this->assertSeletor($html, '#filtro-finalidade input[type=checkbox][name="finalidade[]"]', count(Projeto::FINALIDADES) + 1);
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
        $this->assertCount(12, $this->nomes('/?finalidade=especializacao'));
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
        $exportar = $this->assertSeletor($html, 'input[name=formato][value=csv]', 1)->attr('data-filtrado');
        $this->assertStringContainsString('finalidade=uso_interno', $exportar);

        $csv = $this->get(route('quadros.exportar', ['quadro' => $quadro, 'formato' => 'csv', 'finalidade' => 'uso_interno']))->streamedContent();
        $this->assertSame(5, count(preg_split('/\r?\n/', trim($csv))), 'resumo + cabeçalho + 3 projetos de uso interno');
    }
}
