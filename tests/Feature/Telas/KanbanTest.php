<?php

namespace Tests\Feature\Telas;

use App\Livewire\QuadroProjetos;
use App\Models\Etapa;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

// Visão "Etapas" do quadro: os projetos do semestre em colunas pela etapa atual, arrastáveis entre
// colunas. O quadro tem altura fixa e cada coluna rola por dentro, para muitas linhas não esticarem a página.
class KanbanTest extends TestCase
{
    private function pagina(string $url = '/?visao=etapas'): string
    {
        $resposta = $this->get($url);
        $resposta->assertOk();

        return $resposta->getContent();
    }

    private function coluna(string $html, string $chave)
    {
        return $this->assertSeletor($html, "[data-coluna-kanban={$chave}]", 1);
    }

    public function test_tabela_continua_sendo_o_padrao_e_da_para_trocar_para_etapas(): void
    {
        $this->assertSeletor($this->pagina('/'), '#projetos-linhas a', 12);
        $this->assertSeletor($this->pagina('/'), '[data-coluna-kanban]', 0);

        $html = $this->pagina();
        $this->assertSeletor($html, '#projetos-linhas', 0);
        $this->assertSeletor($html, '[role=radiogroup][aria-label="Modo de visualização"] a[aria-checked=true]', 1, '/Etapas/');

        Livewire::test(QuadroProjetos::class)
            ->call('mudarVisao', 'etapas')->assertSet('visao', 'etapas')
            ->call('mudarVisao', 'outra')->assertSet('visao', 'etapas')
            ->call('mudarVisao', 'tabela')->assertSet('visao', 'tabela');
    }

    public function test_uma_coluna_por_etapa_e_concluidos_com_cada_projeto_na_etapa_atual(): void
    {
        $html = $this->pagina();
        $colunas = $this->assertSeletor($html, '[data-coluna-kanban]', 5);
        $this->assertSame([...Etapa::NOMES, 'concluido'], $colunas->each(fn ($coluna) => $coluna->attr('data-coluna-kanban')));

        $sn = $this->projetoChamado('S/N');
        $this->assertSame(1, $this->coluna($html, 'requisitos')->filter("a#cartao-projeto-{$sn->id}")->count());
        $this->assertSame('10', trim($this->coluna($html, 'requisitos')->filter('.contagem')->text()));
        $this->assertSame('2', trim($this->coluna($html, 'concluido')->filter('.contagem')->text()));
        $this->assertStringContainsString('Nenhum projeto nesta etapa', $this->coluna($html, 'validacao')->text());
    }

    public function test_colunas_rolam_por_dentro_em_vez_de_esticar_a_pagina(): void
    {
        $html = $this->pagina();
        $quadro = $this->assertSeletor($html, '#kanban', 1);
        $this->assertStringContainsString('h-[', $quadro->attr('class'), 'altura fixa do quadro');
        $listas = $this->assertSeletor($html, '[data-coluna-kanban] [data-lista]', 5);
        $listas->each(fn ($lista) => $this->assertStringContainsString('overflow-y-auto', $lista->attr('class')));
    }

    // Celular (16/12/2026): o quadro não deslizava com o dedo em cima dos cartões. A lista de cada coluna
    // tinha overscroll-contain (nos dois eixos), que prende também o gesto de lado e não deixa ele passar para
    // o #kanban; e o Sortable pegava o cartão no primeiro movimento. Agora a lista só segura o vertical e, no
    // toque, o cartão só é pego ao pressionar e segurar.
    public function test_no_celular_o_quadro_desliza_com_o_dedo_em_cima_dos_cartoes(): void
    {
        $html = $this->pagina();
        $this->assertStringContainsString('snap-x', $this->assertSeletor($html, '#kanban', 1)->attr('class'));
        $listas = $this->assertSeletor($html, '[data-coluna-kanban] [data-lista]', 5);
        $listas->each(function ($lista) {
            $this->assertStringContainsString('overscroll-y-contain', $lista->attr('class'));
            $this->assertDoesNotMatchRegularExpression('/(^|\s)overscroll-contain(\s|$)/', $lista->attr('class'));
            $this->assertMatchesRegularExpression('/delay: 300, delayOnTouchOnly: true/', $lista->attr('x-init'));
            $this->assertNotNull($lista->attr('x-on:contextmenu'), 'segurar o cartão não abre o menu do link');
        });
    }

    // Pílulas das etapas no celular: uma por coluna, com a contagem, levando à coluna (#coluna-kanban-...);
    // a primeira começa marcada. Não aparecem com uma etapa expandida (lá já há as abas).
    public function test_no_celular_pilulas_levam_a_cada_etapa(): void
    {
        $html = $this->pagina();
        $nav = $this->assertSeletor($html, 'nav#etapas-kanban[aria-label="Ir para a etapa"]', 1);
        $this->assertStringContainsString('md:hidden', $nav->attr('class'));
        $pilulas = $nav->filter('a[data-ir-etapa]');
        $this->assertSame([...Etapa::NOMES, 'concluido'], $pilulas->each(fn ($pilula) => $pilula->attr('data-ir-etapa')));
        $pilulas->each(function ($pilula) use ($html) {
            $chave = $pilula->attr('data-ir-etapa');
            $this->assertSame("#coluna-kanban-{$chave}", $pilula->attr('href'));
            $this->assertSame("ir('{$chave}')", $pilula->attr('x-on:click.prevent'));
            $this->assertSeletor($html, "section#coluna-kanban-{$chave}[data-coluna-kanban={$chave}]", 1);
        });
        $this->assertSeletor($html, '#etapas-kanban a[aria-current=true]', 1);
        $this->assertSame('requisitos', $this->assertSeletor($html, '#etapas-kanban a[aria-current=true]', 1)->attr('data-ir-etapa'));
        $this->assertMatchesRegularExpression('/Requisitos\s*10/', $pilulas->first()->text());

        $this->assertSeletor($this->pagina('/?visao=etapas&coluna=requisitos'), '#etapas-kanban', 0);
    }

    public function test_cartao_compacto_mostra_so_nome_status_e_progresso_e_abre_o_painel(): void
    {
        $projeto = $this->projetoChamado('Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)');
        $cartao = $this->assertSeletor($this->pagina(), "a#cartao-projeto-{$projeto->id}", 1);

        $this->assertSame("abrir({$projeto->id})", $cartao->attr('wire:click.prevent'));
        $this->assertStringContainsString("projeto={$projeto->id}", $cartao->attr('href'));
        $this->assertStringContainsString('visao=etapas', $cartao->attr('href'));
        $texto = preg_replace('/\s+/', ' ', $cartao->text());
        $this->assertStringContainsString('Inclusão digital', $texto);
        foreach (['TCC', 'Tacy', '0 de '.count(Etapa::NOMES), 'João Lima'] as $trecho) {
            $this->assertStringNotContainsString($trecho, $texto, 'o resto só na etapa expandida');
        }
        $this->assertSame(4, $cartao->filter('[data-etapa]')->count());
    }

    // Drill-down: clicar no título da etapa abre só ela, em grade, com os cartões completos.
    public function test_titulo_da_etapa_expande_a_coluna(): void
    {
        $link = $this->coluna($this->pagina(), 'design')->filter('a[data-expandir-coluna]');
        $this->assertSame("expandirColuna('design')", $link->attr('wire:click.prevent'));
        $this->assertStringContainsString('coluna=design', $link->attr('href'));
        $this->assertStringContainsString('visao=etapas', $link->attr('href'));

        $projeto = $this->projetoChamado('Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)');
        $html = $this->pagina('/?visao=etapas&coluna=requisitos');
        $this->assertSeletor($html, '[data-coluna-kanban]', 1);
        $this->assertSame('10', trim($this->coluna($html, 'requisitos')->filter('.contagem')->text()));
        $cartao = $this->assertSeletor($html, "a#cartao-projeto-{$projeto->id}", 1);
        $this->assertStringContainsString('coluna=requisitos', $cartao->attr('href'));
        $texto = preg_replace('/\s+/', ' ', $cartao->text());
        foreach (['TCC', 'Tacy', '0 de '.count(Etapa::NOMES), 'João Lima, Rafa Torres'] as $trecho) {
            $this->assertStringContainsString($trecho, $texto);
        }
        $this->assertSame(4, $cartao->filter('[data-etapa]')->count());

        // Abas para trocar de etapa (a atual marcada) e o voltar para o quadro inteiro.
        $abas = $this->assertSeletor($html, 'a[data-aba-coluna]', 5);
        $this->assertSame([...Etapa::NOMES, 'concluido'], $abas->each(fn ($aba) => $aba->attr('data-aba-coluna')));
        $this->assertSeletor($html, 'a[data-aba-coluna=requisitos][aria-current=true]', 1);
        $voltar = $this->assertSeletor($html, 'a#voltar-quadro', 1);
        $this->assertSame("expandirColuna('')", $voltar->attr('wire:click.prevent'));
        $this->assertStringNotContainsString('coluna=', $voltar->attr('href'));
    }

    public function test_expandir_ignora_etapa_invalida_e_trocar_de_visao_fecha(): void
    {
        $this->assertSeletor($this->pagina('/?visao=etapas&coluna=outra'), '[data-coluna-kanban]', 5);

        Livewire::withQueryParams(['visao' => 'etapas'])->test(QuadroProjetos::class)
            ->call('expandirColuna', 'concluido')->assertSet('coluna', 'concluido')
            ->call('expandirColuna', 'outra')->assertSet('coluna', 'concluido')
            ->call('expandirColuna', '')->assertSet('coluna', '')
            ->call('expandirColuna', 'design')->call('mudarVisao', 'tabela')->assertSet('coluna', '');
    }

    public function test_cada_etapa_tem_o_mais_para_projeto_novo_nela(): void
    {
        $html = $this->pagina();
        $this->assertSeletor($html, '[data-coluna-kanban] a[data-novo-na-etapa]', 4);
        $this->assertSame("novo('design')", $this->coluna($html, 'design')->filter('a[data-novo-na-etapa]')->attr('wire:click.prevent'));
        $this->assertStringContainsString('etapa=design', $this->coluna($html, 'design')->filter('a[data-novo-na-etapa]')->attr('href'));
        $this->assertSame(0, $this->coluna($html, 'concluido')->filter('a[data-novo-na-etapa]')->count());
    }

    public function test_busca_e_filtro_valem_nas_etapas(): void
    {
        $this->assertSeletor($this->pagina('/?visao=etapas&q=foto'), 'a[id^=cartao-projeto-]', 1, '/Identifica foto/');
        $this->assertSeletor($this->pagina('/?visao=etapas&status=nao_finalizado'), 'a[id^=cartao-projeto-]', 1, '/Sist\. Gestor/');
    }

    public function test_arrastar_o_cartao_para_outra_coluna_move_o_projeto(): void
    {
        $sn = $this->projetoChamado('S/N');
        $tela = Livewire::withQueryParams(['visao' => 'etapas'])->test(QuadroProjetos::class)->call('moverProjeto', $sn->id, 'desenvolvimento');

        $this->assertSame(['concluida', 'concluida', 'em_andamento', 'pendente'], $sn->fresh()->etapas->pluck('estado')->all());
        $this->assertSeletor($tela->html(), "[data-coluna-kanban=desenvolvimento] #cartao-projeto-{$sn->id}", 1);
        $this->assertSeletor($tela->html(), '#contador_em_andamento', 1, '5');
    }

    public function test_mover_ignora_destino_invalido_e_projeto_de_outro_semestre(): void
    {
        $sn = $this->projetoChamado('S/N');
        $agil = $this->projetoChamado('AgilPlack'); // 2026.1, tudo concluído
        Livewire::test(QuadroProjetos::class)
            ->call('moverProjeto', $sn->id, 'outra')
            ->call('moverProjeto', $agil->id, 'requisitos');

        $this->assertSame(['pendente'], $sn->fresh()->etapas->pluck('estado')->unique()->values()->all());
        $this->assertSame(['concluida'], $agil->fresh()->etapas->pluck('estado')->unique()->values()->all());
    }

    public function test_etapas_nao_faz_consultas_por_projeto(): void
    {
        $consultas = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/?visao=etapas')->assertOk();

            return count(DB::getQueryLog());
        };
        $antes = $consultas();
        foreach (range(1, 10) as $n) {
            $this->quadroDoSemestre('2026.2')->projetos()->create(['nome' => "Extra {$n}"]);
        }
        $this->assertSame($antes, $consultas());
    }

    // Soltar em Concluídos não move na hora: o onAdd clica no botão escondido, que a janela de confirmação segura.
    public function test_soltar_em_concluidos_pede_confirmacao(): void
    {
        $html = $this->pagina();
        $botao = $this->assertSeletor($html, 'button#confirmar-conclusao[hidden][data-confirmar]', 1);
        $this->assertSame('Concluir projeto?', $botao->attr('data-confirmar-titulo'));
        $this->assertStringContainsString("moverProjeto(Number(\$el.dataset.projeto), 'concluido')", $botao->attr('x-on:click'));
        $this->assertStringContainsString('confirmar-conclusao', $this->coluna($html, 'concluido')->filter('[data-lista]')->attr('x-init'));
        $this->assertStringNotContainsString('confirmar-conclusao', $this->coluna($html, 'design')->filter('[data-lista]')->attr('x-init'));
    }
}
