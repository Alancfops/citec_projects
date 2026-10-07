<?php

namespace Tests\Feature\Telas;

use App\Livewire\EtapasProjeto;
use App\Livewire\QuadroProjetos;
use App\Models\Etapa;
use App\Models\Projeto;
use Livewire\Livewire;
use Tests\TestCase;

// Etapas de um projeto na janela do quadro: uma lista de estado por etapa, na ordem do fluxo.
class EtapasTest extends TestCase
{
    private function projeto(): Projeto
    {
        return $this->projetoChamado('S/N'); // não iniciado, todas as etapas pendentes
    }

    private function etapa(string $nome = 'design'): Etapa
    {
        return $this->projeto()->etapas()->where('nome', $nome)->firstOrFail();
    }

    private function etapas()
    {
        return Livewire::test(EtapasProjeto::class, ['projeto' => $this->projeto()]);
    }

    // Seletor próprio (pílula com a cor do estado + menu com as 4 opções), no lugar da lista nativa.
    public function test_cada_etapa_tem_um_seletor_de_estado_com_as_4_opcoes(): void
    {
        $etapa = $this->etapa();
        $html = $this->etapas()->html();
        $botao = $this->assertSeletor($html, "button#etapa-{$etapa->id}-estado[aria-haspopup=listbox]", 1);
        $this->assertMatchesRegularExpression('/Pendente/', $botao->text());
        $this->assertMatchesRegularExpression('/Design/', $botao->attr('aria-label'));

        $opcoes = $this->assertSeletor($html, "#etapa-{$etapa->id}-opcoes[role=listbox] [role=option]", 4);
        $this->assertSame(array_values(Etapa::ROTULOS_ESTADO), $opcoes->each(fn ($opcao) => trim($opcao->text())));
        $this->assertSame(['true', 'false', 'false', 'false'], $opcoes->each(fn ($opcao) => $opcao->attr('aria-selected')));
        $this->assertSame("mudarEstado({$etapa->id}, 'em_revisao')", $opcoes->eq(2)->attr('wire:click'));
    }

    public function test_trocar_o_estado_de_uma_etapa_pela_lista(): void
    {
        $etapa = $this->etapa();
        $this->travel(1)->minutes();
        $tela = $this->etapas()->call('mudarEstado', $etapa->id, 'em_revisao')->assertHasNoErrors()->assertDispatched('etapas-alteradas');

        $this->assertSame('em_revisao', $etapa->fresh()->estado);
        $this->assertSame('em_andamento', $this->projeto()->status);
    }

    public function test_estado_invalido_mostra_o_erro_e_nao_muda_nada(): void
    {
        $etapa = $this->etapa();
        $tela = $this->etapas()->call('mudarEstado', $etapa->id, 'talvez')
            ->assertHasErrors(["estado.{$etapa->id}"])->assertNotDispatched('etapas-alteradas');
        $this->assertSame('pendente', $etapa->fresh()->estado);
        $this->assertSeletor($tela->html(), 'p', 1, '/não é válido/');
    }

    public function test_etapa_de_outro_projeto_nao_e_encontrada(): void
    {
        $outra = $this->projetoChamado('Identifica foto')->etapas()->where('nome', 'design')->first();
        $this->etapas()->call('mudarEstado', $outra->id, 'pendente')->assertNotFound();
        $this->assertSame('concluida', $outra->fresh()->estado);
    }

    public function test_resumo_tem_o_progresso_e_uma_lista_por_etapa_na_ordem_do_fluxo(): void
    {
        $requisitos = $this->etapa('requisitos');
        $html = Livewire::test(EtapasProjeto::class, ['projeto' => $this->projeto()])
            ->call('mudarEstado', $requisitos->id, 'concluida')->html();

        $this->assertSeletor($html, 'section', 1, '/1 de 5 concluídas/'); // a barra de progresso fica na faixa da gaveta
        $this->assertSame(array_values(Etapa::ROTULOS_NOME), $this->assertSeletor($html, 'ol > li .nome-etapa', 5)->each(fn ($l) => trim($l->text())));
        $this->assertSeletor($html, "button#etapa-{$requisitos->id}-estado", 1, '/Concluída/');
        $this->assertSeletor($html, "#etapa-{$requisitos->id}-opcoes [role=option][aria-selected=true]", 1, 'Concluída');
        $this->assertSeletor($html, '[data-cartao-projeto]', 0);
    }

    public function test_quadro_atualiza_status_linha_e_contadores_quando_as_etapas_mudam(): void
    {
        $projeto = $this->projeto();
        $tela = Livewire::test(QuadroProjetos::class)->call('abrir', $projeto->id);
        $this->assertSeletor($tela->html(), '#contador_nao_iniciado', 1, '5');

        $this->etapa()->update(['estado' => 'em_andamento']);
        $tela->dispatch('etapas-alteradas');
        $this->assertSeletor($tela->html(), "#status-projeto-{$projeto->id} span", 1, 'Em andamento');
        $this->assertSeletor($tela->html(), "#linha-projeto-{$projeto->id}", 1, '/Em andamento/');
        $this->assertSeletor($tela->html(), '#contador_nao_iniciado', 1, '4');
        $this->assertSeletor($tela->html(), '#contador_em_andamento', 1, '5');
    }
}
