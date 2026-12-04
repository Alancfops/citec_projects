<?php

namespace Tests\Feature\Telas;

use App\Livewire\AnexosProjeto;
use App\Livewire\EtapasProjeto;
use App\Livewire\FormularioProjeto;
use App\Livewire\ImportarProjetos;
use App\Livewire\ObservacaoProjeto;
use App\Livewire\QuadroProjetos;
use App\Livewire\TransferirProjeto;
use App\Models\Projeto;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

// As permissões dos perfis (e do Personalizado) valendo de verdade (16/11/2026): o que a conta não pode fazer
// some da tela e é recusado no servidor. O caso de uso é o visitante: conta externa com o Personalizado.
class PermissoesTest extends TestCase
{
    private function entrarComPermissoes(array $permissoes): Usuario
    {
        $usuario = new Usuario(['nome' => 'Visitante', 'email' => 'visitante'.Usuario::count().'@parceiro.com.br', 'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => $permissoes]);
        $usuario->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();
        $this->actingAs($usuario);

        return $usuario;
    }

    private function visitante(): Usuario
    {
        return $this->entrarComPermissoes(['ver_quadro']);
    }

    private function projeto(): Projeto
    {
        return $this->projetoChamado('Biomedcells 2.0'); // 2026.2, o semestre vigente nos testes
    }

    // --- Model ---

    public function test_pode_segue_o_perfil_ou_as_permissoes_do_personalizado(): void
    {
        $citec = Usuario::porEmail('citec@cesmac.edu.br');
        foreach (array_keys(PreviaAcessos::PERMISSOES) as $permissao) {
            $this->assertTrue($citec->pode($permissao), $permissao);
        }

        $professora = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $this->assertTrue($professora->pode('mudar_etapas'));
        $this->assertFalse($professora->pode('excluir_projetos'));

        $visitante = $this->visitante();
        $this->assertTrue($visitante->pode('ver_quadro'));
        $this->assertFalse($visitante->pode('editar_projetos'));
        $this->assertFalse($visitante->pode('nao_existe'));
    }

    // --- Rotas ---

    public function test_visitante_ve_o_quadro_mas_nao_o_resto(): void
    {
        $this->visitante();
        $quadro = $this->quadroDoSemestre('2026.2');

        $this->get('/')->assertOk();
        $this->get("/quadros/{$quadro->id}")->assertOk();
        $this->get("/quadros/{$quadro->id}/exportar/csv")->assertForbidden();
        $this->get('/importacao/modelo.csv')->assertForbidden();
        $this->post('/quadros', ['semestre' => '2027.1'])->assertForbidden();
        $this->get('/usuarios')->assertForbidden();
    }

    // Conta antiga só com as chaves do registro (saiu em 12/2026): fica como quem não vê nada.
    public function test_quem_so_tinha_o_registro_ve_o_aviso_de_sem_acesso(): void
    {
        $this->entrarComPermissoes(['ver_registro', 'exportar_registro']);
        $quadro = $this->quadroDoSemestre('2026.2');

        $this->get('/')->assertForbidden();
        $this->get("/quadros/{$quadro->id}")->assertForbidden();
    }

    public function test_conta_sem_nenhuma_area_ve_aviso_com_botao_de_sair(): void
    {
        $this->entrarComPermissoes([]);

        $resposta = $this->get('/');
        $resposta->assertForbidden();
        $this->assertSeletor($resposta->getContent(), 'form[action="'.route('sair').'"] button', 1);
        $resposta->assertSee('Fale com a equipe CITEC');
    }

    public function test_anexo_abre_para_quem_ve_o_quadro_e_nao_para_quem_nao_ve_nada(): void
    {
        Storage::fake('local');
        $anexo = $this->projeto()->anexarArquivo(UploadedFile::fake()->create('termo.pdf', 10, 'application/pdf'));

        $this->visitante();
        $this->get(route('anexos.show', $anexo))->assertOk();

        $this->entrarComPermissoes([]);
        $this->get(route('anexos.show', $anexo))->assertForbidden();
    }

    // --- Ações do quadro ---

    public function test_visitante_nao_muda_etapa_nem_exclui_nem_cria(): void
    {
        $this->visitante();
        $projeto = $this->projeto();
        $etapaAntes = $projeto->status;

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'concluido')->assertForbidden();
        Livewire::withQueryParams(['projeto' => $projeto->id])->test(QuadroProjetos::class)->call('excluir')->assertForbidden();
        Livewire::withQueryParams(['projeto' => $projeto->id])->test(QuadroProjetos::class)->call('alternarNaoFinalizado')->assertForbidden();
        Livewire::withQueryParams(['projeto' => $projeto->id])->test(QuadroProjetos::class)->call('editar')->assertForbidden();
        Livewire::test(QuadroProjetos::class)->call('novo')->assertForbidden();
        Livewire::test(QuadroProjetos::class)->call('importar')->assertForbidden();
        Livewire::test(QuadroProjetos::class, ['quadro' => $this->quadroDoSemestre('2026.1')])->call('excluirSemestre')->assertForbidden();

        $this->assertNotNull(Projeto::find($projeto->id));
        $this->assertSame($etapaAntes, $projeto->fresh()->status);
    }

    public function test_painel_de_edicao_pela_url_nao_abre_para_o_visitante(): void
    {
        $this->visitante();
        $projeto = $this->projeto();

        Livewire::withQueryParams(['painel' => 'novo'])->test(QuadroProjetos::class)->assertSet('painel', '');
        Livewire::withQueryParams(['painel' => 'importar'])->test(QuadroProjetos::class)->assertSet('painel', '');
        Livewire::withQueryParams(['projeto' => $projeto->id, 'painel' => 'editar'])->test(QuadroProjetos::class)->assertSet('painel', '');
    }

    public function test_componentes_do_painel_recusam_o_visitante(): void
    {
        $this->visitante();
        $projeto = $this->projeto();
        $quadro = $this->quadroDoSemestre('2026.2');

        Livewire::test(EtapasProjeto::class, ['projeto' => $projeto])
            ->call('mudarEstado', $projeto->etapas()->first()->id, 'concluida')->assertForbidden();
        Livewire::test(ObservacaoProjeto::class, ['projeto' => $projeto])->set('texto', 'oi')->call('salvar')->assertForbidden();
        Livewire::test(AnexosProjeto::class, ['projeto' => $projeto])
            ->set('url', 'https://exemplo.com')->call('salvarLink')->assertForbidden();
        Livewire::test(FormularioProjeto::class, ['quadro' => $quadro])->assertForbidden();
        Livewire::test(ImportarProjetos::class, ['quadro' => $quadro])->assertForbidden();
        Livewire::test(TransferirProjeto::class, ['projeto' => $projeto])->assertForbidden();
        // O envio é recusado antes de o arquivo chegar à pasta temporária.
        $arquivo = [['name' => 'termo.pdf', 'size' => 1000, 'type' => 'application/pdf']];
        Livewire::test(AnexosProjeto::class, ['projeto' => $projeto])->call('_startUpload', 'arquivo', $arquivo, false)->assertForbidden();

        $this->assertSame(0, $projeto->recados()->where('texto', 'oi')->count());
        $this->assertSame(0, $projeto->anexos()->count());
    }

    public function test_painel_do_visitante_nao_mostra_botoes_de_mudar(): void
    {
        $this->visitante();
        $projeto = $this->projeto();
        $html = $this->get("/?projeto={$projeto->id}")->getContent();

        $this->assertSeletor($html, '[role=dialog] button[wire\:click=editar]', 0);
        $this->assertSeletor($html, '[role=dialog] button[wire\:click=excluir]', 0);
        $this->assertSeletor($html, '[role=dialog] button[wire\:click=escrever]', 0);
        $this->assertSeletor($html, '[role=dialog] [wire\:click^=mudarEstado]', 0);
        $this->assertSeletor($html, '[role=dialog] input[type=file]', 0);
        $this->assertSeletor($html, 'a[wire\:click\.prevent=novo]', 0);
        $this->assertSeletor($html, 'a[wire\:click\.prevent=importar]', 0);
        $this->assertSeletor($html, '[aria-controls=janela-exportar]', 0);
        $this->assertSeletor($html, '#excluir-semestre', 0);
    }

    // --- Perfis prontos ---

    public function test_professora_muda_etapas_mas_nao_exclui(): void
    {
        $this->entrarComo('ana.souza@cesmac.edu.br');
        $projeto = $this->projeto();

        Livewire::test(QuadroProjetos::class)->call('moverProjeto', $projeto->id, 'concluido')->assertOk();
        $this->assertSame('concluido', $projeto->fresh()->status);
        Livewire::withQueryParams(['projeto' => $projeto->id])->test(QuadroProjetos::class)->call('excluir')->assertForbidden();
        $this->assertSeletor($this->get("/?projeto={$projeto->id}")->getContent(), '[role=dialog] button[wire\:click=excluir]', 0);
    }
}
