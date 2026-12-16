<?php

namespace Tests\Feature\Telas;

use App\Livewire\HashProjeto;
use App\Livewire\QuadroProjetos;
use App\Models\Projeto;
use App\Models\Usuario;
use Livewire\Livewire;
use Tests\TestCase;

// Hash do projeto (14/12/2026): texto livre na janela do projeto, só com o status Concluído e só para quem
// edita projetos. Reaberto, o hash fica guardado e só some da tela.
class HashProjetoTest extends TestCase
{
    private const SECAO = '[data-hash-projeto]';

    private function concluido(): Projeto
    {
        return $this->projetoChamado('Identifica foto'); // 2026.2, concluído nos dados de exemplo
    }

    private function emAndamento(): Projeto
    {
        return $this->projetoChamado('Biomedcells 2.0');
    }

    private function tela(Projeto $projeto)
    {
        return Livewire::test(HashProjeto::class, ['projeto' => $projeto]);
    }

    public function test_citec_salva_o_hash_de_um_projeto_concluido(): void
    {
        $projeto = $this->concluido();

        $tela = $this->tela($projeto)->assertSet('hash', null)
            ->call('editar')->assertSet('editando', true)
            ->set('hash', "  a3f5c9e1d2b4  \n")
            ->call('salvar')->assertHasNoErrors()->assertSet('editando', false);

        $this->assertSame('a3f5c9e1d2b4', $projeto->fresh()->hash);
        $this->assertSeletor($tela->html(), self::SECAO, 1, '/a3f5c9e1d2b4/');
    }

    // Auditoria de 16/12/2026: a seção some fora do Concluído, mas a ação forjada também não grava.
    public function test_salvar_forjado_em_projeto_que_nao_esta_concluido_nao_grava(): void
    {
        $projeto = $this->emAndamento();

        $this->tela($projeto)->set('hash', 'forjado')->call('salvar')->assertHasErrors('hash');

        $this->assertNull($projeto->fresh()->hash);
    }

    public function test_cancelar_volta_ao_hash_gravado(): void
    {
        $projeto = $this->concluido();
        $projeto->update(['hash' => 'gravado']);

        $this->tela($projeto)->call('editar')->set('hash', 'rascunho')->call('cancelar')
            ->assertSet('editando', false)->assertSet('hash', 'gravado');

        $this->assertSame('gravado', $projeto->fresh()->hash);
    }

    public function test_hash_so_com_espacos_vira_nulo(): void
    {
        $projeto = $this->concluido();
        $projeto->update(['hash' => 'antigo']);

        $this->tela($projeto)->call('editar')->set('hash', "   \t ")->call('salvar')->assertHasNoErrors();

        $this->assertNull($projeto->fresh()->hash);
    }

    public function test_hash_zero_e_gravado(): void
    {
        $projeto = $this->concluido();

        $this->tela($projeto)->call('editar')->set('hash', ' 0 ')->call('salvar')->assertHasNoErrors();

        $this->assertSame('0', $projeto->fresh()->hash);
    }

    public function test_hash_acima_de_500_caracteres_e_recusado(): void
    {
        $projeto = $this->concluido();

        $this->tela($projeto)->call('editar')->set('hash', str_repeat('a', 501))->call('salvar')
            ->assertHasErrors(['hash' => 'max'])->assertSet('editando', true);
        $this->assertNull($projeto->fresh()->hash);

        $this->tela($projeto)->call('editar')->set('hash', str_repeat('b', 500))->call('salvar')->assertHasNoErrors();
        $this->assertSame(str_repeat('b', 500), $projeto->fresh()->hash);
    }

    public function test_secao_nao_aparece_em_projeto_nao_concluido(): void
    {
        $projeto = $this->emAndamento();
        $projeto->update(['hash' => 'escondido']);

        $html = $this->tela($projeto)->html();

        $this->assertSeletor($html, self::SECAO, 0);
        $this->assertStringNotContainsString('escondido', $html);
    }

    public function test_secao_aparece_quando_as_etapas_concluem(): void
    {
        $projeto = $this->emAndamento();
        $tela = $this->tela($projeto);
        $this->assertSeletor($tela->html(), self::SECAO, 0);

        $projeto->etapas()->where('nome', 'validacao')->firstOrFail()->mudarPara('concluida');
        $this->assertSame('concluido', $projeto->fresh()->status);

        $tela->dispatch('etapas-alteradas');
        $this->assertSeletor($tela->html(), self::SECAO, 1);
    }

    public function test_reabrir_o_projeto_esconde_mas_mantem_o_hash(): void
    {
        $projeto = $this->concluido();
        $projeto->update(['hash' => 'guardado']);
        $tela = $this->tela($projeto);
        $this->assertSeletor($tela->html(), self::SECAO, 1, '/guardado/');

        $projeto->etapas()->where('nome', 'validacao')->firstOrFail()->mudarPara('em_andamento');
        $tela->dispatch('etapas-alteradas');

        $this->assertSeletor($tela->html(), self::SECAO, 0);
        $tela->assertSet('hash', null); // nem no estado do componente, que vai para o navegador
        $this->assertSame('guardado', $projeto->fresh()->hash);
    }

    // "Marcar como não finalizado" também tira o projeto de Concluído: a janela avisa e a seção some.
    public function test_marcar_como_nao_finalizado_esconde_a_secao(): void
    {
        $projeto = $this->concluido();
        $projeto->update(['hash' => 'guardado']);
        $tela = $this->tela($projeto);

        Livewire::test(QuadroProjetos::class)->call('abrir', $projeto->id)->call('alternarNaoFinalizado')
            ->assertDispatched('status-alterado');
        $tela->dispatch('status-alterado');

        $this->assertSeletor($tela->html(), self::SECAO, 0);
        $tela->assertSet('hash', null);
        $this->assertSame('guardado', $projeto->fresh()->hash);
    }

    public function test_sem_editar_projetos_nao_ve_nem_salva(): void
    {
        $projeto = $this->concluido();
        $projeto->update(['hash' => 'segredo', 'logins_texto' => '2021104455']);
        $this->actingAs(Usuario::criar(['nome' => 'Aluno', 'perfil' => 'desenvolvedor', 'login_cesmac' => '2021104455']));

        $tela = $this->tela($projeto);
        $this->assertSeletor($tela->html(), self::SECAO, 0);
        $this->assertStringNotContainsString('segredo', $tela->html());

        $tela->set('hash', 'forjado')->call('salvar')->assertForbidden();
        $this->assertSame('segredo', $projeto->fresh()->hash);
    }
}
