<?php

namespace Tests\Feature\Telas;

use App\Livewire\UsuariosPermissoes;
use App\Models\Recado;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

// Auditoria de 16/12/2026: gerenciar usuários é só da CITEC (a permissão "usuarios" saiu das configuráveis),
// há uma única conta CITEC (o email do setor) e a CITEC pode excluir contas, além de desativar.
class GestaoUsuariosSoCitecTest extends TestCase
{
    private function conta(string $email, string $perfil, array $permissoes = []): Usuario
    {
        $conta = new Usuario(['nome' => "Conta {$email}", 'email' => $email, 'perfil' => $perfil, 'permissoes' => $permissoes ?: null]);
        $conta->forceFill(['password' => Usuario::SENHA_EXEMPLO, 'trocar_senha' => false])->save();

        return $conta;
    }

    private function citec(): Usuario
    {
        return Usuario::porEmail('citec@cesmac.edu.br');
    }

    // --- A. Gestão de usuários só pela CITEC ---

    public function test_usuarios_nao_e_mais_permissao_configuravel(): void
    {
        $this->assertArrayNotHasKey('usuarios', PreviaAcessos::PERMISSOES);
    }

    public function test_personalizado_com_usuarios_salvo_nao_abre_a_tela_nem_as_acoes(): void
    {
        $gestora = $this->conta('gestora@cesmac.edu.br', PreviaAcessos::PERSONALIZADO, ['ver_quadro', 'usuarios']);
        $this->actingAs($gestora);

        $this->assertFalse($gestora->podeGerenciarUsuarios());
        $this->get(route('usuarios'))->assertForbidden();
        Livewire::test(UsuariosPermissoes::class)->assertForbidden();
    }

    public function test_acao_do_componente_montado_recusa_quem_perdeu_o_acesso(): void
    {
        $alvo = Usuario::porEmail('lucas.pereira@cesmac.edu.br');
        $tela = Livewire::test(UsuariosPermissoes::class);
        $this->entrarComo('ana.souza@cesmac.edu.br'); // a sessão passa a ser de quem não gerencia

        $tela->call('alternarAtivo', $alvo->id)->assertForbidden();
        $this->assertTrue($alvo->fresh()->ativo);
    }

    public function test_salvar_usuario_forjado_com_a_permissao_usuarios_nao_grava(): void
    {
        Mail::fake();
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Forjada')->set('formUsuario.acesso', 'externo')->set('formUsuario.email', 'forjada@parceiro.com.br')
            ->set('formUsuario.perfil', PreviaAcessos::PERSONALIZADO)
            ->set('formUsuario', ['editando' => null, 'nome' => 'Forjada', 'acesso' => 'externo', 'login_cesmac' => '', 'email' => 'forjada@parceiro.com.br',
                'perfil' => PreviaAcessos::PERSONALIZADO, 'permissoes' => ['ver_quadro', 'usuarios']])
            ->call('salvarUsuario');

        $this->assertFalse(Usuario::whereJsonContains('permissoes', 'usuarios')->exists());
    }

    public function test_migracao_tira_usuarios_das_permissoes_salvas(): void
    {
        $gestora = $this->conta('gestora@cesmac.edu.br', PreviaAcessos::PERSONALIZADO, ['ver_quadro', 'usuarios']);
        $soUsuarios = $this->conta('so.usuarios@cesmac.edu.br', PreviaAcessos::PERSONALIZADO, ['usuarios']);

        (require database_path('migrations/2026_12_16_120000_tira_usuarios_das_permissoes_salvas.php'))->up();

        $this->assertSame(['ver_quadro'], json_decode(DB::table('usuarios')->where('id', $gestora->id)->value('permissoes'), true));
        $this->assertSame([], json_decode(DB::table('usuarios')->where('id', $soUsuarios->id)->value('permissoes'), true));
    }

    // --- B. Uma única conta CITEC ---

    public function test_perfil_citec_nao_e_dado_ao_criar_conta(): void
    {
        Mail::fake();
        Livewire::test(UsuariosPermissoes::class)->call('novoUsuario')
            ->set('formUsuario.nome', 'Outra CITEC')->set('formUsuario.perfil', 'citec')->set('formUsuario.email', 'outra.citec@cesmac.edu.br')
            ->call('salvarUsuario')->assertHasErrors('formUsuario.perfil');

        $this->assertNull(Usuario::porEmail('outra.citec@cesmac.edu.br'));
        $this->assertSame(1, Usuario::where('perfil', 'citec')->count());
    }

    public function test_perfil_citec_nao_e_dado_ao_editar_conta(): void
    {
        Mail::fake();
        $ana = Usuario::porEmail('contato@parceiro.com.br');
        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $ana->id)
            ->set('formUsuario.perfil', 'citec')->call('salvarUsuario')->assertHasErrors('formUsuario.perfil');

        $this->assertSame('professora', $ana->fresh()->perfil);
    }

    public function test_conta_citec_nao_e_rebaixada_por_acao_forjada(): void
    {
        $citec = $this->citec();
        Livewire::test(UsuariosPermissoes::class)->call('editarUsuario', $citec->id)
            ->set('formUsuario.perfil', 'professora')->call('salvarUsuario');

        $this->assertSame('citec', $citec->fresh()->perfil);
    }

    public function test_outra_conta_citec_tambem_nao_e_rebaixada(): void
    {
        $outra = $this->conta('antiga.citec@cesmac.edu.br', 'citec');
        Livewire::test(UsuariosPermissoes::class)
            ->set('formUsuario', ['editando' => $outra->id, 'nome' => 'Antiga', 'acesso' => 'externo', 'login_cesmac' => '', 'email' => $outra->email,
                'perfil' => 'professora', 'permissoes' => []])
            ->call('salvarUsuario');

        $this->assertSame('citec', $outra->fresh()->perfil);
    }

    public function test_conta_citec_nao_e_desativada(): void
    {
        $outra = $this->conta('antiga.citec@cesmac.edu.br', 'citec');
        Livewire::test(UsuariosPermissoes::class)->call('alternarAtivo', $outra->id)->call('alternarAtivo', $this->citec()->id);

        $this->assertTrue($outra->fresh()->ativo);
        $this->assertTrue($this->citec()->ativo);
    }

    public function test_perfis_atribuiveis_nao_tem_o_citec(): void
    {
        $this->assertNotContains('citec', array_column(PreviaAcessos::perfisAtribuiveis(), 'id'));
        $this->assertContains('professora', array_column(PreviaAcessos::perfisAtribuiveis(), 'id'));
    }

    public function test_dados_de_exemplo_tem_uma_conta_citec(): void
    {
        $this->assertSame(1, Usuario::where('perfil', 'citec')->count());
    }

    // --- C. Excluir usuário ---

    public function test_exclui_a_conta_e_os_recados_ficam_com_o_nome(): void
    {
        $lucas = Usuario::porEmail('lucas.pereira@cesmac.edu.br');
        $projeto = $this->projetoChamado('Nosso Lar');
        $recado = $projeto->adicionarRecado('Protótipo revisado.', $lucas);
        $projeto->confirmarPeloCliente('prototipo', $lucas);

        Livewire::test(UsuariosPermissoes::class)->call('excluirUsuario', $lucas->id)
            ->assertSet('avisoUsuarios', 'Lucas Pereira foi excluído.');

        $this->assertNull(Usuario::find($lucas->id));
        $recado = Recado::find($recado->id);
        $this->assertSame('Lucas Pereira', $recado->autor);
        $this->assertNull($recado->usuario_id);
        $this->assertSame(1, $projeto->confirmacoesCliente()->count());
    }

    public function test_nao_exclui_a_propria_conta_nem_a_citec(): void
    {
        $outra = $this->conta('antiga.citec@cesmac.edu.br', 'citec');
        Livewire::test(UsuariosPermissoes::class)->call('excluirUsuario', $this->citec()->id)->call('excluirUsuario', $outra->id);

        $this->assertNotNull($this->citec());
        $this->assertNotNull($outra->fresh());
    }

    public function test_excluir_sem_permissao_da_403(): void
    {
        $lucas = Usuario::porEmail('lucas.pereira@cesmac.edu.br');
        $tela = Livewire::test(UsuariosPermissoes::class);
        $this->entrarComo('ana.souza@cesmac.edu.br');

        $tela->call('excluirUsuario', $lucas->id)->assertForbidden();
        $this->assertNotNull($lucas->fresh());
    }
}
