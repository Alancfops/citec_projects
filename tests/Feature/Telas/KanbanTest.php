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
        $colunas = $this->assertSeletor($html, '[data-coluna-kanban]', 6);
        $this->assertSame([...Etapa::NOMES, 'concluido'], $colunas->each(fn ($coluna) => $coluna->attr('data-coluna-kanban')));

        $sn = $this->projetoChamado('S/N');
        $this->assertSame(1, $this->coluna($html, 'requisitos')->filter("a#cartao-projeto-{$sn->id}")->count());
        $this->assertSame('10', trim($this->coluna($html, 'requisitos')->filter('.contagem')->text()));
        $this->assertSame('2', trim($this->coluna($html, 'concluido')->filter('.contagem')->text()));
        $this->assertStringContainsString('Nenhum projeto nesta etapa', $this->coluna($html, 'publicacao')->text());
    }

    public function test_colunas_rolam_por_dentro_em_vez_de_esticar_a_pagina(): void
    {
        $html = $this->pagina();
        $quadro = $this->assertSeletor($html, '#kanban', 1);
        $this->assertStringContainsString('h-[', $quadro->attr('class'), 'altura fixa do quadro');
        $listas = $this->assertSeletor($html, '[data-coluna-kanban] [data-lista]', 6);
        $listas->each(fn ($lista) => $this->assertStringContainsString('overflow-y-auto', $lista->attr('class')));
    }

    public function test_cartao_compacto_mostra_finalidade_cliente_progresso_e_devs_e_abre_o_painel(): void
    {
        $projeto = $this->projetoChamado('Inclusão digital e o apoio à tomada de decisão p/ microempreendedores de Maceió (Plat. Web + I.A.)');
        $cartao = $this->assertSeletor($this->pagina(), "a#cartao-projeto-{$projeto->id}", 1);

        $this->assertSame("abrir({$projeto->id})", $cartao->attr('wire:click.prevent'));
        $this->assertStringContainsString("projeto={$projeto->id}", $cartao->attr('href'));
        $this->assertStringContainsString('visao=etapas', $cartao->attr('href'));
        $texto = preg_replace('/\s+/', ' ', $cartao->text());
        foreach (['TCC', 'Tacy', '0 de 5', 'João Lima, Rafa Torres'] as $trecho) {
            $this->assertStringContainsString($trecho, $texto);
        }
        $this->assertSame(5, $cartao->filter('[data-etapa]')->count());
    }

    public function test_cada_etapa_tem_o_mais_para_projeto_novo_nela_e_o_rodape_conta_os_projetos(): void
    {
        $html = $this->pagina();
        $this->assertSeletor($html, '[data-coluna-kanban] a[data-novo-na-etapa]', 5);
        $this->assertSame("novo('design')", $this->coluna($html, 'design')->filter('a[data-novo-na-etapa]')->attr('wire:click.prevent'));
        $this->assertStringContainsString('etapa=design', $this->coluna($html, 'design')->filter('a[data-novo-na-etapa]')->attr('href'));
        $this->assertSame(0, $this->coluna($html, 'concluido')->filter('a[data-novo-na-etapa]')->count());
        $this->assertSeletor($html, '#total-kanban', 1, '12 de 12 projetos neste quadro');
        $this->assertSeletor($this->pagina('/?visao=etapas&q=foto'), '#total-kanban', 1, '/^\s*1 de 12/');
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

        $this->assertSame(['concluida', 'concluida', 'em_andamento', 'pendente', 'pendente'], $sn->fresh()->etapas->pluck('estado')->all());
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
}
