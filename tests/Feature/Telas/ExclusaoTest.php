<?php

namespace Tests\Feature\Telas;

use App\Livewire\QuadroProjetos;
use App\Models\Anexo;
use App\Models\Etapa;
use App\Models\Projeto;
use App\Models\Quadro;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// Excluir projeto (pelo painel, com confirmação) e excluir semestre (só o vazio: sem projetos, sem
// projetos transferidos dele e que não seja o vigente, que a raiz recriaria na hora).
class ExclusaoTest extends TestCase
{
    // --- Projeto ---

    public function test_painel_do_projeto_tem_botao_de_excluir_com_confirmacao(): void
    {
        $projeto = $this->projetoChamado('Biomedcells 2.0');
        $botao = $this->assertSeletor($this->get("/?projeto={$projeto->id}")->getContent(), '#painel-rodape button[wire\:click=excluir]', 1);
        $this->assertSame('Excluir projeto', $botao->attr('aria-label'));
        $this->assertSame('Excluir projeto', $botao->attr('title'));
        $this->assertStringContainsString('botao-perigo', $botao->attr('class')); // contorno vermelho, só a lixeira
        $this->assertSame('', trim($botao->text()));
        $this->assertSame('Excluir projeto?', $botao->attr('data-confirmar-titulo'));
        $this->assertSame('Excluir projeto', $botao->attr('data-confirmar-botao'));
        $this->assertNotNull($botao->attr('data-confirmar-perigo'));
        $this->assertStringContainsString('Biomedcells 2.0', $botao->attr('data-confirmar'));
        // Logo depois do Editar, lado a lado.
        $this->assertSeletor($this->get("/?projeto={$projeto->id}")->getContent(), '#painel-rodape > button[wire\\:click=editar] + button[wire\\:click=excluir]', 1);
    }

    public function test_excluir_apaga_o_projeto_as_etapas_e_os_anexos(): void
    {
        Storage::fake('local');
        $projeto = $this->projetoChamado('Biomedcells 2.0');
        $anexo = $projeto->anexarArquivo(UploadedFile::fake()->create('termo.pdf', 10, 'application/pdf'));

        Livewire::withQueryParams(['projeto' => $projeto->id])->test(QuadroProjetos::class)
            ->call('excluir')
            ->assertSet('projeto', null)
            ->assertSet('aviso', 'Projeto “Biomedcells 2.0” excluído.');

        $this->assertNull(Projeto::find($projeto->id));
        $this->assertSame(0, Etapa::where('projeto_id', $projeto->id)->count());
        $this->assertNull(Anexo::find($anexo->id));
        Storage::disk('local')->assertMissing($anexo->caminho);
    }

    public function test_excluir_sem_projeto_aberto_nao_faz_nada(): void
    {
        $antes = Projeto::count();
        Livewire::test(QuadroProjetos::class)->call('excluir')->assertSet('aviso', '');
        $this->assertSame($antes, Projeto::count());
    }

    public function test_nao_exclui_projeto_de_outro_semestre(): void
    {
        $deOutro = $this->projetoChamado('Nosso Lar'); // 2026.1; a tela é a de 2026.2
        Livewire::withQueryParams(['projeto' => $deOutro->id])->test(QuadroProjetos::class)->call('excluir');
        $this->assertNotNull(Projeto::find($deOutro->id));
    }

    // --- Semestre ---

    public function test_janela_de_confirmacao_tem_o_modo_so_de_aviso(): void
    {
        $janela = $this->assertSeletor($this->get('/')->getContent(), '#confirmacao', 1);
        $this->assertSame(1, $janela->filter('button[data-entendi]')->count());
    }

    public function test_semestre_vazio_mostra_botao_de_excluir_com_confirmacao(): void
    {
        $vazio = Quadro::create(['semestre' => '2027.1']);
        $botao = $this->assertSeletor($this->get(route('quadros.show', $vazio))->getContent(), 'button#excluir-semestre[wire\:click=excluirSemestre]', 1);
        $this->assertNotNull($botao->attr('data-confirmar-perigo'));
        $this->assertNull($botao->attr('data-confirmar-aviso'));
        $this->assertStringContainsString('2027.1', $botao->attr('data-confirmar'));
    }

    public function test_semestre_com_projetos_mostra_o_botao_sem_confirmacao(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');
        $botao = $this->assertSeletor($this->get(route('quadros.show', $quadro))->getContent(), 'button#excluir-semestre[wire\\:click=excluirSemestre]', 1);
        // Não pode sair: o clique abre a janela só de aviso (um botão "Entendi"), com o motivo.
        $this->assertNotNull($botao->attr('data-confirmar-aviso'));
        $this->assertNull($botao->attr('data-confirmar-perigo'));
        $this->assertSame('Não é possível excluir', $botao->attr('data-confirmar-titulo'));
        $this->assertSame($quadro->motivoParaNaoExcluir(), $botao->attr('data-confirmar'));
        $this->assertSeletor($this->get('/')->getContent(), 'button#excluir-semestre', 1);
    }

    public function test_clicar_em_semestre_com_projetos_avisa_o_motivo(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');
        $total = $quadro->projetos()->count();

        Livewire::test(QuadroProjetos::class, ['quadro' => $quadro])->call('excluirSemestre')
            ->assertNoRedirect()
            ->assertSet('aviso', "O semestre 2026.1 não pode ser excluído porque tem {$total} projetos. Exclua ou transfira os projetos antes.");
    }

    public function test_clicar_no_vigente_vazio_avisa_que_e_o_vigente(): void
    {
        $vigente = $this->quadroDoSemestre('2026.2');
        $vigente->projetos()->each(fn ($projeto) => $projeto->delete());

        Livewire::test(QuadroProjetos::class)->call('excluirSemestre')
            ->assertSet('aviso', 'O semestre 2026.2 é o vigente e não pode ser excluído.');
    }

    public function test_excluir_semestre_vazio_volta_para_o_vigente(): void
    {
        $vazio = Quadro::create(['semestre' => '2027.1']);

        Livewire::test(QuadroProjetos::class, ['quadro' => $vazio])
            ->call('excluirSemestre')
            ->assertRedirect(route('raiz'));

        $this->assertNull(Quadro::find($vazio->id));
        $this->assertSame('Semestre 2027.1 excluído.', session('aviso'));
    }

    public function test_nao_exclui_semestre_com_projetos(): void
    {
        $quadro = $this->quadroDoSemestre('2026.1');
        Livewire::test(QuadroProjetos::class, ['quadro' => $quadro])->call('excluirSemestre')->assertNoRedirect();
        $this->assertNotNull(Quadro::find($quadro->id));
    }

    public function test_nao_exclui_semestre_de_onde_saiu_um_projeto_transferido(): void
    {
        $origem = Quadro::create(['semestre' => '2027.1']);
        $projeto = $origem->projetos()->create(['nome' => 'Vai mudar de semestre']);
        $projeto->transferirPara($this->quadroDoSemestre('2026.2'));

        $this->assertFalse($origem->fresh()->podeSerExcluido());
        Livewire::test(QuadroProjetos::class, ['quadro' => $origem])->call('excluirSemestre')->assertNoRedirect()
            ->assertSet('aviso', 'O semestre 2027.1 não pode ser excluído porque projetos foram transferidos dele para outros semestres.');
        $this->assertNotNull(Quadro::find($origem->id));
    }

    public function test_semestre_vigente_nao_pode_ser_excluido(): void
    {
        $vigente = $this->quadroDoSemestre('2026.2');
        $vigente->projetos()->each(fn ($projeto) => $projeto->delete());
        $this->assertFalse($vigente->podeSerExcluido());
        $this->assertTrue(Quadro::create(['semestre' => '2027.1'])->podeSerExcluido());
    }
}
