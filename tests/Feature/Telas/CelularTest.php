<?php

namespace Tests\Feature\Telas;

use App\Livewire\QuadroProjetos;
use App\Models\Projeto;
use Livewire\Livewire;
use Tests\TestCase;

// Layout do celular (design de 26/10/2026): cabeçalho enxuto com um menu "⋯" (Exportar, Importar,
// tema), "Novo projeto" ao lado do título e os filtros numa janela aberta pelo botão "Filtros".
class CelularTest extends TestCase
{
    private function pagina(string $url): string
    {
        return $this->get($url)->assertOk()->getContent();
    }

    public function test_menu_de_acoes_do_celular_tem_exportar_importar_e_tema(): void
    {
        $menu = $this->assertSeletor($this->pagina('/'), 'header #menu-acoes', 1);
        $this->assertStringContainsString('md:hidden', $menu->attr('class'));
        $this->assertSame(1, $menu->filter('button[aria-haspopup=dialog]')->reduce(fn ($b) => str_contains($b->text(), 'Exportar'))->count());
        $this->assertStringContainsString('painel=importar', $menu->filter('a')->reduce(fn ($a) => str_contains($a->text(), 'Importar'))->attr('href'));
        $this->assertSame(1, $menu->filter('#alternar-tema-menu')->count());
    }

    public function test_menu_de_acoes_do_registro_tem_exportar_e_tema_sem_importar(): void
    {
        $menu = $this->assertSeletor($this->pagina(route('registro')), 'header #menu-acoes', 1);
        $this->assertStringContainsString('Exportar', $menu->text());
        $this->assertStringNotContainsString('Importar', $menu->text());
        $this->assertSame(1, $menu->filter('#alternar-tema-menu')->count());
    }

    public function test_novo_projeto_fica_ao_lado_do_titulo_no_celular(): void
    {
        $botao = $this->assertSeletor($this->pagina('/'), '#novo-projeto-movel', 1, '/Novo projeto/');
        $this->assertStringContainsString('md:hidden', $botao->attr('class'));
        $this->assertStringContainsString('painel=novo', $botao->attr('href'));
    }

    public function test_no_celular_filtros_ficam_numa_janela_aberta_pelo_botao(): void
    {
        $html = $this->pagina('/?status=concluido&finalidade=tcc');
        $this->assertStringContainsString('max-md:hidden', $this->assertSeletor($html, '#filtros-linha', 1)->attr('class'));

        $botao = $this->assertSeletor($html, '#abrir-filtros[aria-haspopup=dialog]', 1, '/Filtros/');
        $this->assertStringContainsString('md:hidden', $botao->attr('class'));
        $this->assertSame('2', trim($botao->filter('.quantidade')->text()), 'status + uma finalidade');

        $janela = $this->assertSeletor($html, '#filtros-movel[role=dialog]', 1);
        $this->assertSame(5, $janela->filter('input[type=radio][wire\\:model\\.live=status]')->count());
        $this->assertSame(count(Projeto::FINALIDADES) + 1, $janela->filter('input[type=checkbox][wire\\:model\\.live=finalidades]')->count());
        $this->assertMatchesRegularExpression('/Ver \d+ projetos?/', $janela->filter('#ver-projetos')->text());
    }

    public function test_sem_filtro_o_botao_nao_mostra_quantidade(): void
    {
        $botao = $this->assertSeletor($this->pagina('/'), '#abrir-filtros', 1);
        $this->assertSame(0, $botao->filter('.quantidade')->count());
    }

    public function test_limpar_filtros_zera_status_e_finalidade(): void
    {
        Livewire::test(QuadroProjetos::class)
            ->set('status', 'concluido')->set('finalidades', ['tcc'])
            ->call('limparFiltros')
            ->assertSet('status', '')->assertSet('finalidades', [])->assertSet('finalidade', '');
    }

    public function test_no_registro_a_etapa_fica_na_janela_de_filtros_no_celular(): void
    {
        $html = $this->pagina(route('registro', ['etapa' => 'envio_documentacao']));
        $this->assertStringContainsString('max-md:hidden', $this->assertSeletor($html, '#filtro-etapa-registro', 1)->attr('class'));

        $botao = $this->assertSeletor($html, '#abrir-filtros[aria-haspopup=dialog]', 1, '/Filtros/');
        $this->assertStringContainsString('md:hidden', $botao->attr('class'));
        $this->assertSame('1', trim($botao->filter('.quantidade')->text()));

        $janela = $this->assertSeletor($html, '#filtros-movel[role=dialog]', 1);
        $this->assertSame(6, $janela->filter('input[type=radio][wire\\:model\\.live=etapa]')->count());
        $this->assertMatchesRegularExpression('/Ver \d+ projetos?/', $janela->filter('#ver-projetos')->text());
    }

    public function test_registro_nas_etapas_nao_tem_botao_de_filtros(): void
    {
        $html = $this->pagina(route('registro', ['visao' => 'etapas']));
        $this->assertSeletor($html, '#abrir-filtros', 0);
        $this->assertSeletor($html, '#filtros-movel', 0);
    }

    // --- Janela de exportar (celular e computador) ---

    public function test_exportar_abre_janela_com_os_tres_formatos(): void
    {
        $html = $this->pagina('/');
        $janela = $this->assertSeletor($html, '#janela-exportar[role=dialog]', 1);
        $this->assertSame('Exportar projetos', trim($janela->filter('h2')->text()));
        $this->assertSame(['xlsx', 'csv', 'pdf'], $janela->filter('input[name=formato]')->each(fn ($i) => $i->attr('value')));
        $this->assertStringContainsString('/exportar/xlsx', $janela->filter('#baixar-exportacao')->attr('href'));
        $this->assertSame(0, $janela->filter('input[name=escopo]')->count(), 'sem filtro não há o que escolher');
        $this->assertSeletor($html, 'header button[aria-controls=janela-exportar]', 2); // computador + menu do celular
    }

    public function test_com_filtro_a_janela_deixa_escolher_o_semestre_inteiro(): void
    {
        $janela = $this->assertSeletor($this->pagina('/?status=concluido'), '#janela-exportar', 1);
        $this->assertSame(['filtrado', 'inteiro'], $janela->filter('input[name=escopo]')->each(fn ($i) => $i->attr('value')));
        $csv = $janela->filter('input[name=formato][value=csv]');
        $this->assertStringContainsString('status=concluido', $csv->attr('data-filtrado'));
        $this->assertStringNotContainsString('status=', $csv->attr('data-inteiro'));
    }

    // --- Janela de importar ---

    public function test_janela_de_importar_segue_o_design(): void
    {
        $html = $this->pagina('/?painel=importar');
        $this->assertSeletor($html, 'aside[role=dialog] .sobretitulo', 1, 'Arquivos');
        $this->assertSeletor($html, 'aside[role=dialog] h2', 1, 'Importar projetos');
        $this->assertSeletor($html, 'aside[role=dialog]', 1, '/Selecione a planilha com os projetos/');
        $this->assertSeletor($html, 'aside[role=dialog] details[open] summary', null, '/O que a planilha precisa ter/');
        $this->assertSeletor($html, 'aside[role=dialog] button', null, '/Cancelar/');
    }

    // Como a de exportar: janela centralizada com margem também no celular, não a tela toda.
    public function test_janela_de_importar_nao_ocupa_a_tela_toda_no_celular(): void
    {
        $janela = $this->assertSeletor($this->pagina('/?painel=importar'), 'aside[role=dialog]', 1);
        $fundo = explode(' ', $janela->ancestors()->first()->attr('class'));
        $this->assertContains('items-center', $fundo);
        $this->assertContains('p-4', $fundo);
        $this->assertContains('rounded-lg', explode(' ', $janela->attr('class')));
    }
}
