<?php

namespace Tests\Feature\Telas;

use App\Livewire\FormularioProjeto;
use App\Livewire\ObservacaoProjeto;
use App\Models\Projeto;
use Livewire\Livewire;
use Tests\TestCase;

// Observação do projeto: texto livre que qualquer pessoa pode deixar, editável direto na gaveta e na
// página do projeto (sem abrir o formulário inteiro) e também no formulário.
class ObservacaoTest extends TestCase
{
    private function projeto(): Projeto
    {
        return $this->projetoChamado('S/N');
    }

    public function test_sem_observacao_oferece_adicionar(): void
    {
        Livewire::test(ObservacaoProjeto::class, ['projeto' => $this->projeto()])
            ->assertSee('Nenhuma observação')
            ->assertSeeHtml('wire:click="editar"')
            ->assertSee('Adicionar observação');
    }

    public function test_adicionar_e_salvar_observacao(): void
    {
        $tela = Livewire::test(ObservacaoProjeto::class, ['projeto' => $this->projeto()])
            ->call('editar')
            ->assertSet('editando', true)
            ->set('texto', "  Aguardando o logo do cliente.\nReunião dia 10.  ")
            ->call('salvar')
            ->assertHasNoErrors()
            ->assertSet('editando', false)
            ->assertDispatched('observacao-salva');

        $this->assertSame("Aguardando o logo do cliente.\nReunião dia 10.", $this->projeto()->observacao);
        $this->assertSeletor($tela->html(), '#observacao-projeto-'.$this->projeto()->id.' p.whitespace-pre-line', 1, '/Aguardando o logo do cliente\\.\\s+Reunião dia 10\\./');
        $tela->assertSee('Editar');
    }

    public function test_editar_traz_o_texto_atual_e_cancelar_nao_salva(): void
    {
        $projeto = $this->projeto();
        $projeto->update(['observacao' => 'Original']);

        $tela = Livewire::test(ObservacaoProjeto::class, ['projeto' => $projeto])
            ->call('editar')->assertSet('texto', 'Original');
        $this->assertSeletor($tela->html(), 'textarea#observacao-'.$projeto->id.'[maxlength="2000"]', 1);

        $tela->set('texto', 'Mudado')->call('cancelar')->assertSet('editando', false);
        $this->assertSame('Original', $projeto->fresh()->observacao);
    }

    public function test_apagar_o_texto_remove_a_observacao(): void
    {
        $projeto = $this->projeto();
        $projeto->update(['observacao' => 'Some']);
        Livewire::test(ObservacaoProjeto::class, ['projeto' => $projeto])->call('editar')->set('texto', '  ')->call('salvar');
        $this->assertNull($projeto->fresh()->observacao);
    }

    public function test_texto_longo_demais_mostra_o_erro_e_nao_salva(): void
    {
        $tela = Livewire::test(ObservacaoProjeto::class, ['projeto' => $this->projeto()])
            ->call('editar')->set('texto', str_repeat('a', 2001))->call('salvar')
            ->assertHasErrors(['texto'])->assertSet('editando', true);
        $this->assertNull($this->projeto()->observacao);
        $this->assertSeletor($tela->html(), 'textarea[aria-invalid=true]', 1);
    }

    public function test_observacao_aparece_na_janela_do_projeto(): void
    {
        $projeto = $this->projeto();
        $projeto->update(['observacao' => 'Visível nos dois lugares']);
        $this->assertSeletor($this->get("/?projeto={$projeto->id}")->getContent(), "[role=dialog] #observacao-projeto-{$projeto->id}", 1, '/Visível nos dois lugares/');
    }

    public function test_formulario_tem_o_campo_de_observacao(): void
    {
        $quadro = $this->quadroDoSemestre('2026.2');
        $tela = Livewire::test(FormularioProjeto::class, ['quadro' => $quadro]);
        $this->assertSeletor($tela->html(), 'label[for=observacao]', 1, 'Observação');
        $this->assertSeletor($tela->html(), 'textarea#observacao[wire\:model=observacao]', 1);

        $tela->set('nome', 'Com observação')->set('observacao', 'Anotado no cadastro')->call('salvar')->assertHasNoErrors();
        $this->assertSame('Anotado no cadastro', Projeto::where('nome', 'Com observação')->value('observacao'));
    }
}
