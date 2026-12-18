<?php

namespace Tests\Feature\Telas;

use App\Livewire\QuadroProjetos;
use App\Livewire\TransferirProjeto;
use App\Models\Projeto;
use App\Models\Quadro;
use Livewire\Livewire;
use Tests\TestCase;

// Transferir um projeto para outro semestre: leva etapas e observação e passa a mostrar de onde veio.
class TransferenciaTest extends TestCase
{
    private function projeto(): Projeto
    {
        return $this->projetoChamado('Biomedcells 2.0'); // 2026.2, em andamento
    }

    private function quadro2027(): Quadro
    {
        return Quadro::create(['semestre' => '2027.1']);
    }

    public function test_transferir_move_o_projeto_e_registra_o_semestre_de_origem(): void
    {
        $destino = $this->quadro2027();
        $projeto = $this->projeto();
        $projeto->etapas()->where('nome', 'requisitos')->first()->update(['estado' => 'concluida']);
        $projeto->adicionarRecado('Leva junto');

        $projeto->fresh()->transferirPara($destino);

        $movido = $projeto->fresh();
        $this->assertSame([$destino->id, $this->quadroDoSemestre('2026.2')->id], [$movido->quadro_id, $movido->quadro_origem_id]);
        $this->assertNotNull($movido->transferido_em);
        $this->assertSame('2026.2', $movido->quadroOrigem->semestre);
        $this->assertSame(['concluida', 'pendente'], $movido->etapas->pluck('estado')->unique()->values()->all());
        $this->assertSame(['em_andamento', ['Leva junto']], [$movido->status, $movido->recados()->pluck('texto')->all()]);
    }

    public function test_tela_de_transferir_lista_os_outros_semestres_e_confirma(): void
    {
        $destino = $this->quadro2027();
        $tela = Livewire::test(TransferirProjeto::class, ['projeto' => $this->projeto()]);
        $opcoes = $this->assertSeletor($tela->call('abrir')->html(), '#semestre-destino-opcoes[role=listbox] [role=option]', 2);
        $this->assertSame(['Semestre 2027.1', 'Semestre 2026.1'], $opcoes->each(fn ($opcao) => trim($opcao->text())));
        $this->assertSame("\$set('destino', '{$destino->id}')", $opcoes->eq(0)->attr('wire:click'));

        $tela->set('destino', $destino->id)->call('transferir')
            ->assertHasNoErrors()
            ->assertDispatched('projeto-transferido');
        $this->assertSame($destino->id, $this->projeto()->quadro_id);
    }

    public function test_nao_transfere_para_o_mesmo_semestre_nem_sem_escolher(): void
    {
        $tela = Livewire::test(TransferirProjeto::class, ['projeto' => $this->projeto()])->call('abrir');
        $tela->call('transferir')->assertHasErrors(['destino']);
        $tela->set('destino', $this->quadroDoSemestre('2026.2')->id)->call('transferir')->assertHasErrors(['destino']);
        $this->assertSame('2026.2', $this->projeto()->quadro->semestre);
    }

    public function test_nao_transfere_se_ja_existe_projeto_com_o_mesmo_nome_no_destino(): void
    {
        $antigo = $this->quadroDoSemestre('2026.1');
        $antigo->projetos()->create(['nome' => 'biomedcells 2.0']);
        Livewire::test(TransferirProjeto::class, ['projeto' => $this->projeto()])->call('abrir')
            ->set('destino', $antigo->id)->call('transferir')
            ->assertHasErrors(['destino' => 'Já existe um projeto chamado “Biomedcells 2.0” em 2026.1.']);
        $this->assertSame('2026.2', $this->projeto()->quadro->semestre);
    }

    public function test_quadro_fecha_a_janela_e_avisa_depois_de_transferir(): void
    {
        $destino = $this->quadro2027();
        $projeto = $this->projeto();
        $projeto->transferirPara($destino);

        $tela = Livewire::test(QuadroProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.2')])
            ->call('abrir', $projeto->id)
            ->dispatch('projeto-transferido', semestre: '2027.1')
            ->assertSet('projeto', null)
            ->assertSee('Projeto transferido para 2027.1')
            ->assertDontSee('Biomedcells 2.0');
    }

    public function test_projeto_transferido_mostra_a_origem_na_tabela_no_cartao_e_na_janela(): void
    {
        $destino = $this->quadro2027();
        $projeto = $this->projeto();
        $projeto->transferirPara($destino);

        $tabela = $this->get(route('quadros.show', $destino))->getContent();
        $this->assertSeletor($tabela, "#linha-projeto-{$projeto->id}", 1, '/Transferido de 2026\.2/');
        // O selo fica no cartão completo, da etapa expandida.
        $etapa = $projeto->fresh()->etapaAtual()?->nome ?? 'concluido';
        $kanban = $this->get(route('quadros.show', ['quadro' => $destino, 'visao' => 'etapas', 'coluna' => $etapa]))->getContent();
        $this->assertSeletor($kanban, "#cartao-projeto-{$projeto->id}", 1, '/Transferido de 2026\.2/');
        $janela = $this->get(route('quadros.show', ['quadro' => $destino, 'projeto' => $projeto->id]))->getContent();
        $this->assertSeletor($janela, '[role=dialog]', 1, '/Transferido de 2026\.2/');
    }

    public function test_janela_do_projeto_oferece_transferir(): void
    {
        $html = $this->get('/?projeto='.$this->projeto()->id)->getContent();
        $this->assertSeletor($html, '[role=dialog] button', 1, '/Transferir para outro semestre/');
        $botao = $this->assertSeletor($html, '#painel-rodape button', 1, '/Transferir para outro semestre/'); // no rodapé, depois de editar e excluir
        $this->assertStringContainsString('botao-secundario', $botao->attr('class'));
        $this->assertSame('Transferir para outro semestre', $botao->attr('aria-label'));
    }

    // A planilha exportada só leva as colunas dos dois modelos do setor: a origem fica na tela.
    public function test_exportacao_traz_o_transferido_no_semestre_de_destino(): void
    {
        $destino = $this->quadro2027();
        $this->projeto()->transferirPara($destino);
        $csv = $this->get(route('quadros.exportar', ['quadro' => $destino, 'formato' => 'csv']))->streamedContent();
        $this->assertStringContainsString('2027.1;"Biomedcells 2.0"', $csv);
        $this->assertStringNotContainsString('Transferido de', $csv);
    }
}
