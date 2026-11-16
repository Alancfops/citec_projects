<?php

namespace Tests\Feature\Telas;

use App\Livewire\Entrar;
use App\Livewire\TrocarSenha;
use App\Mail\CodigoRecuperacao;
use App\Mail\SenhaTemporaria;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

// Login de verdade (03/11/2026): entra pelo email acadêmico. Só a CITEC cria contas; a senha temporária
// chega por email e o primeiro acesso obriga a criar a própria. "Esqueceu a senha?" manda um código de
// 6 números. Todas as telas do sistema pedem login.
class LoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->sairDaConta();
    }

    private function contaNova(array $dados = []): Usuario
    {
        Mail::fake();

        return Usuario::criarComSenhaTemporaria(['nome' => 'Bruno Alves', 'email' => 'bruno.alves@cesmac.edu.br', 'perfil' => 'citec', ...$dados]);
    }

    private function senhaEnviada(): string
    {
        return Mail::sent(SenhaTemporaria::class)->last()->senha;
    }

    // --- Tela ---

    public function test_tela_de_login_tem_cartao_com_email_senha_e_olhinho(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $cartao = $this->assertSeletor($html, 'form#cartao-login', 1);
        $this->assertSame('email', $cartao->filter('input#email')->attr('type'));
        $this->assertSame('password', $cartao->filter('input#senha')->attr('type'));
        $this->assertSame(1, $cartao->filter('button#mostrar-senha[aria-pressed]')->count());
        $this->assertSame(1, $cartao->filter('button[wire\:click=esqueciSenha]')->count());
        $this->assertSeletor($html, 'a[href*="cadastro"], a[href*="registrar"]', 0, 'quem dá acesso é a CITEC');
        $this->assertSeletor($html, 'main button#alternar-tema', 1);
    }

    public function test_cesmaquinho_tem_todas_as_poses_e_a_estampa_so_no_computador(): void
    {
        $html = $this->get(route('login'))->getContent();

        $poses = $this->assertSeletor($html, '#cesmaquinho img[data-pose]', 7)->each(fn ($img) => $img->attr('data-pose'));
        $this->assertEqualsCanonicalizing(['olhos-abertos', 'acenando', 'tapando-olhos', 'espiando', 'piscando', 'maos-na-cintura', 'sono'], $poses);
        foreach ($poses as $pose) {
            $this->assertFileExists(public_path("cesmaquinho/{$pose}.webp"));
        }

        $lado = $this->assertSeletor($html, '#lado-login', 1);
        $this->assertStringContainsString('max-md:hidden', $lado->attr('class'), 'no celular só o cartão e o Cesmaquinho');
        $estampa = array_unique($lado->filter('.estampa-login img')->each(fn ($img) => basename($img->attr('src'))));
        $this->assertCount(8, $estampa);
    }

    // --- Entrar ---

    public function test_todas_as_telas_pedem_login(): void
    {
        foreach (['/', route('registro'), route('usuarios'), route('quadros.show', $this->quadroDoSemestre('2026.1'))] as $endereco) {
            $this->get($endereco)->assertRedirect(route('login'));
        }
    }

    public function test_campos_vazios_dao_erro(): void
    {
        Livewire::test(Entrar::class)->call('entrar')
            ->assertHasErrors(['email' => 'required', 'senha' => 'required'])
            ->assertDispatched('login-erro')
            ->assertNoRedirect();
    }

    public function test_email_ou_senha_errados_dao_o_mesmo_erro(): void
    {
        foreach ([['citec@cesmac.edu.br', 'errada123'], ['ninguem@cesmac.edu.br', Usuario::SENHA_EXEMPLO]] as [$email, $senha]) {
            Livewire::test(Entrar::class)->set('email', $email)->set('senha', $senha)->call('entrar')
                ->assertHasErrors('senha')
                ->assertSee('Email ou senha incorretos.')
                ->assertDispatched('login-erro')
                ->assertNoRedirect();
        }
        $this->assertGuest();
    }

    public function test_entra_com_email_sem_diferenca_de_maiusculas_e_volta_para_o_quadro(): void
    {
        Livewire::test(Entrar::class)->set('email', '  CITEC@cesmac.edu.br ')->set('senha', Usuario::SENHA_EXEMPLO)->call('entrar')
            ->assertHasNoErrors()
            ->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs(Usuario::porEmail('citec@cesmac.edu.br'));
        $this->assertNotNull(Usuario::porEmail('citec@cesmac.edu.br')->ultimo_acesso_em);
    }

    // Login externo (13/11/2026): parcerias e a CITEC entram com email, de qualquer domínio, e senha.
    public function test_cartao_de_email_e_para_parceiros_e_equipe_citec(): void
    {
        $html = $this->get(route('login'))->getContent();

        $this->assertSeletor($html, '#cartao-login .sobretitulo', 1, 'Parceiros e equipe CITEC');
        $this->assertSeletor($html, '#cartao-login label[for=email]', 1, '/^\s*Email\s*$/');
        $this->assertSeletor($html, '#cartao-login input#email[placeholder="nome@exemplo.com"]', 1);
    }

    public function test_esqueci_a_senha_nao_fala_em_email_academico(): void
    {
        $html = Livewire::test(Entrar::class)->call('esqueciSenha')->html();

        $this->assertSeletor($html, '#cartao-esqueci p', null, '/Digite o email com que você entra\./');
        $this->assertStringNotContainsString('email acadêmico', $html);
    }

    public function test_parceiro_entra_com_email_e_senha(): void
    {
        Livewire::test(Entrar::class)->set('email', 'Contato@Parceiro.com.br')->set('senha', Usuario::SENHA_EXEMPLO)->call('entrar')
            ->assertHasNoErrors()->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs(Usuario::porEmail('contato@parceiro.com.br'));
    }

    public function test_conta_desativada_nao_entra(): void
    {
        Usuario::porEmail('pedro.nunes@cesmac.edu.br')->forceFill(['login_cesmac' => null])->save(); // externa: entra com senha
        Livewire::test(Entrar::class)->set('email', 'pedro.nunes@cesmac.edu.br')->set('senha', Usuario::SENHA_EXEMPLO)->call('entrar')
            ->assertHasErrors('senha')
            ->assertSee('Sua conta está desativada. Fale com a equipe CITEC.');
        $this->assertGuest();
    }

    public function test_muitas_tentativas_erradas_bloqueiam_por_um_tempo(): void
    {
        $tela = Livewire::test(Entrar::class)->set('email', 'citec@cesmac.edu.br');
        foreach (range(1, 5) as $vez) {
            $tela->set('senha', "errada{$vez}")->call('entrar');
        }

        $tela->set('senha', Usuario::SENHA_EXEMPLO)->call('entrar')
            ->assertHasErrors('senha')
            ->assertSee('Muitas tentativas');
        $this->assertGuest();
    }

    // --- Primeiro acesso ---

    public function test_primeiro_acesso_com_a_senha_temporaria_obriga_a_trocar(): void
    {
        $conta = $this->contaNova();

        Livewire::test(Entrar::class)->set('email', $conta->email)->set('senha', $this->senhaEnviada())->call('entrar')
            ->assertRedirect(route('senha.trocar'));

        // Enquanto não troca, qualquer tela leva de volta para a troca.
        $this->get('/')->assertRedirect(route('senha.trocar'));
        $this->get(route('senha.trocar'))->assertOk()->assertSee('Crie a sua senha');
    }

    public function test_senha_temporaria_vencida_manda_usar_o_esqueci_a_senha(): void
    {
        $conta = $this->contaNova();
        Carbon::setTestNow(Carbon::now()->addDays(Usuario::DIAS_SENHA_TEMPORARIA + 1));

        Livewire::test(Entrar::class)->set('email', $conta->email)->set('senha', $this->senhaEnviada())->call('entrar')
            ->assertHasErrors('senha')
            ->assertSee('Sua senha temporária venceu');
        $this->assertGuest();
    }

    public function test_trocar_senha_confere_tamanho_e_confirmacao_e_libera_o_sistema(): void
    {
        $conta = $this->contaNova();
        $this->actingAs($conta);

        Livewire::test(TrocarSenha::class)->set('senha', 'curta')->set('senha_confirmation', 'curta')->call('salvar')
            ->assertHasErrors('senha')->assertSee('A senha precisa ter pelo menos 8 caracteres');
        Livewire::test(TrocarSenha::class)->set('senha', 'Senha2026')->set('senha_confirmation', 'outra-coisa')->call('salvar')
            ->assertHasErrors(['senha' => 'confirmed']);

        Livewire::test(TrocarSenha::class)->set('senha', 'Senha2026')->set('senha_confirmation', 'Senha2026')->call('salvar')
            ->assertHasNoErrors()
            ->assertRedirect(route('raiz'));

        $conta->refresh();
        $this->assertFalse($conta->trocar_senha);
        $this->assertTrue(Hash::check('Senha2026', $conta->password));
        $this->get('/')->assertOk();
    }

    public function test_quem_ja_trocou_nao_fica_na_tela_de_troca(): void
    {
        $this->entrarComo('citec@cesmac.edu.br');

        $this->get(route('senha.trocar'))->assertRedirect(route('raiz'));
    }

    // --- Esqueci a senha ---

    public function test_esqueci_a_senha_manda_codigo_e_cria_senha_nova(): void
    {
        Mail::fake();
        $tela = Livewire::test(Entrar::class)->set('email', 'citec@cesmac.edu.br')->call('esqueciSenha')
            ->assertSet('etapa', 'esqueci')
            ->call('enviarCodigo')
            ->assertHasNoErrors()
            ->assertSet('etapa', 'codigo');
        $codigo = Mail::sent(CodigoRecuperacao::class)->first()->codigo;

        $tela->set('codigo', $codigo === '000000' ? '111111' : '000000')->call('conferirCodigo')
            ->assertHasErrors('codigo')->assertSet('etapa', 'codigo');

        $tela->set('codigo', $codigo)->call('conferirCodigo')->assertHasNoErrors()->assertSet('etapa', 'nova-senha')
            ->set('novaSenha', 'NovaSenha2026')->set('novaSenha_confirmation', 'NovaSenha2026')->call('salvarNovaSenha')
            ->assertHasNoErrors()
            ->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($citec = Usuario::porEmail('citec@cesmac.edu.br'));
        $this->assertTrue(Hash::check('NovaSenha2026', $citec->password));
    }

    public function test_esqueci_a_senha_nao_revela_quem_tem_conta(): void
    {
        Mail::fake();

        foreach (['ninguem@cesmac.edu.br', 'pedro.nunes@cesmac.edu.br'] as $email) {
            Livewire::test(Entrar::class)->set('email', $email)->call('esqueciSenha')->call('enviarCodigo')
                ->assertHasNoErrors()
                ->assertSet('etapa', 'codigo')
                ->assertSee('Se esse email tiver acesso');
        }
        Mail::assertNothingSent();
    }

    public function test_esqueci_a_senha_no_primeiro_acesso_tambem_serve(): void
    {
        $conta = $this->contaNova();
        $conta->enviarCodigoRecuperacao();
        $codigo = Mail::sent(CodigoRecuperacao::class)->last()->codigo;

        Livewire::test(Entrar::class)->set('email', $conta->email)->set('etapa', 'codigo')->set('codigo', $codigo)->call('conferirCodigo')
            ->set('novaSenha', 'Bruno2026')->set('novaSenha_confirmation', 'Bruno2026')->call('salvarNovaSenha')
            ->assertRedirect(route('raiz'));

        $this->assertFalse($conta->fresh()->trocar_senha);
        $this->get('/')->assertOk();
    }

    public function test_email_que_nao_sai_no_esqueci_a_senha_responde_igual(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP fora do ar'));

        Livewire::test(Entrar::class)->set('email', 'citec@cesmac.edu.br')->call('esqueciSenha')->call('enviarCodigo')
            ->assertHasNoErrors()->assertSet('etapa', 'codigo')->assertSee('Se esse email tiver acesso');
    }

    public function test_conta_desativada_na_tela_de_troca_nao_grava_a_senha(): void
    {
        $conta = $this->contaNova();
        $this->actingAs($conta);
        Usuario::whereKey($conta->id)->update(['ativo' => false]);

        Livewire::test(TrocarSenha::class)->set('senha', 'Senha2026')->set('senha_confirmation', 'Senha2026')->call('salvar')
            ->assertRedirect(route('login'));

        $this->assertTrue($conta->fresh()->trocar_senha);
        $this->assertGuest();
    }

    public function test_pular_a_etapa_do_codigo_nao_troca_a_senha(): void
    {
        Livewire::test(Entrar::class)->set('email', 'ana.souza@cesmac.edu.br')->set('etapa', 'nova-senha')->set('codigo', '123456')
            ->set('novaSenha', 'Invasor2026')->set('novaSenha_confirmation', 'Invasor2026')->call('salvarNovaSenha')
            ->assertHasErrors('codigo')
            ->assertNoRedirect();

        $this->assertGuest();
        $this->assertTrue(Hash::check(Usuario::SENHA_EXEMPLO, Usuario::porEmail('ana.souza@cesmac.edu.br')->password));
    }

    // --- Senha nova igual à atual (16/11/2026) ---

    public function test_esqueci_a_senha_recusa_a_mesma_senha_e_o_codigo_continua_valendo(): void
    {
        Usuario::porEmail('citec@cesmac.edu.br')->definirSenha('Citec2026');
        Mail::fake();
        $tela = Livewire::test(Entrar::class)->set('email', 'citec@cesmac.edu.br')->call('esqueciSenha')->call('enviarCodigo');
        $codigo = Mail::sent(CodigoRecuperacao::class)->first()->codigo;
        $tela->set('codigo', $codigo)->call('conferirCodigo');

        $tela->set('novaSenha', 'Citec2026')->set('novaSenha_confirmation', 'Citec2026')->call('salvarNovaSenha')
            ->assertHasErrors('novaSenha')->assertSee('A senha nova precisa ser diferente da atual.')
            ->assertSet('etapa', 'nova-senha')->assertNoRedirect();
        $this->assertGuest();

        // Com outra senha, o mesmo código ainda serve.
        $tela->set('novaSenha', 'Outra2027')->set('novaSenha_confirmation', 'Outra2027')->call('salvarNovaSenha')
            ->assertHasNoErrors()->assertRedirect(route('raiz'));
        $this->assertTrue(Hash::check('Outra2027', Usuario::porEmail('citec@cesmac.edu.br')->password));
    }

    public function test_sem_o_codigo_certo_nao_revela_se_a_senha_e_a_atual(): void
    {
        // Quem chuta a senha atual sem o código recebe o erro do código, não o de "senha igual".
        Usuario::porEmail('citec@cesmac.edu.br')->definirSenha('Citec2026');
        Livewire::test(Entrar::class)->set('email', 'citec@cesmac.edu.br')->set('etapa', 'nova-senha')->set('codigo', '123456')
            ->set('novaSenha', 'Citec2026')->set('novaSenha_confirmation', 'Citec2026')->call('salvarNovaSenha')
            ->assertHasErrors('codigo')->assertHasNoErrors('novaSenha')->assertDontSee('diferente da atual');
    }

    public function test_primeiro_acesso_nao_aceita_a_senha_temporaria_como_nova(): void
    {
        $conta = $this->contaNova();
        $temporaria = $this->senhaEnviada();
        $this->actingAs($conta);

        Livewire::test(TrocarSenha::class)->set('senha', $temporaria)->set('senha_confirmation', $temporaria)->call('salvar')
            ->assertHasErrors('senha')->assertSee('A senha nova precisa ser diferente da atual.')->assertNoRedirect();
        $this->assertTrue($conta->fresh()->trocar_senha);
    }

    public function test_senha_nova_fora_do_formato_diz_o_que_falta(): void
    {
        $conta = $this->contaNova();
        $this->actingAs($conta);

        Livewire::test(TrocarSenha::class)->set('senha', 'abcdefgh1')->set('senha_confirmation', 'abcdefgh1')->call('salvar')
            ->assertHasErrors('senha')->assertSee('A senha precisa ter pelo menos 1 letra maiúscula e 4 números.');
        $this->assertTrue($conta->fresh()->trocar_senha);
    }

    public function test_telas_de_senha_nova_mostram_o_formato(): void
    {
        $conta = $this->contaNova();
        $this->actingAs($conta);

        $html = $this->get(route('senha.trocar'))->getContent();
        $this->assertSeletor($html, '#senha-requisitos li', 4);
        $this->assertSeletor($html, '#senha-requisitos', 1, '/4 números/');
    }

    // --- Sair ---

    public function test_sair_encerra_a_sessao(): void
    {
        $this->entrarComo('citec@cesmac.edu.br');
        $html = $this->get('/')->getContent();

        $form = $this->assertSeletor($html, '#conta-menu form[method=POST]', 1, '/Sair/');
        $this->assertSame(route('sair'), $form->attr('action'));

        $this->post(route('sair'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_conta_desativada_no_meio_do_uso_e_tirada_do_sistema(): void
    {
        $lucas = Usuario::porEmail('lucas.pereira@cesmac.edu.br');
        $this->actingAs($lucas);
        $lucas->forceFill(['ativo' => false])->save();

        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // --- Só a CITEC entra com email e senha; as outras contas entram pelo SSO (10/11/2026) ---

    public function test_conta_fora_da_citec_nao_entra_com_senha_e_o_erro_e_o_mesmo(): void
    {
        Livewire::test(Entrar::class)->set('email', 'ana.souza@cesmac.edu.br')->set('senha', Usuario::SENHA_EXEMPLO)->call('entrar')
            ->assertHasErrors(['senha' => 'Email ou senha incorretos.'])
            ->assertDispatched('login-erro')
            ->assertNoRedirect();
        $this->assertGuest();
    }

    public function test_conta_fora_da_citec_desativada_tambem_recebe_o_erro_generico(): void
    {
        Livewire::test(Entrar::class)->set('email', 'pedro.nunes@cesmac.edu.br')->set('senha', Usuario::SENHA_EXEMPLO)->call('entrar')
            ->assertHasErrors(['senha' => 'Email ou senha incorretos.']);
        $this->assertGuest();
    }

    public function test_esqueci_a_senha_nao_manda_codigo_para_conta_fora_da_citec(): void
    {
        Mail::fake();

        Livewire::test(Entrar::class)->set('email', 'ana.souza@cesmac.edu.br')->call('esqueciSenha')->call('enviarCodigo')
            ->assertHasNoErrors()->assertSet('etapa', 'codigo')->assertSee('Se esse email tiver acesso');
        Mail::assertNothingSent();
    }

    // Um código pedido antes da mudança não pode virar senha para quem não é da CITEC.
    public function test_codigo_antigo_de_conta_fora_da_citec_nao_cria_senha(): void
    {
        Mail::fake();
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $ana->enviarCodigoRecuperacao();
        $codigo = Mail::sent(CodigoRecuperacao::class)->last()->codigo;
        $senhaAntes = $ana->password;

        Livewire::test(Entrar::class)->set('email', $ana->email)->set('etapa', 'codigo')->set('codigo', $codigo)->call('conferirCodigo')
            ->assertHasErrors('codigo')->assertSet('etapa', 'codigo');
        Livewire::test(Entrar::class)->set('email', $ana->email)->set('etapa', 'nova-senha')->set('codigo', $codigo)
            ->set('novaSenha', 'AnaSouza2026')->set('novaSenha_confirmation', 'AnaSouza2026')->call('salvarNovaSenha')
            ->assertHasErrors('codigo')->assertNoRedirect();

        $this->assertSame($senhaAntes, $ana->fresh()->password);
        $this->assertGuest();
    }

    // Do cadastro ao uso: a conta da CITEC entra com a senha temporária e é obrigada a criar a sua.
    public function test_conta_da_citec_nova_troca_a_senha_temporaria_no_primeiro_login(): void
    {
        Mail::fake();
        $conta = Usuario::criar(['nome' => 'Outra CITEC', 'email' => 'outra.citec@cesmac.edu.br', 'perfil' => 'citec']);

        Livewire::test(Entrar::class)->set('email', 'outra.citec@cesmac.edu.br')->set('senha', $this->senhaEnviada())->call('entrar')
            ->assertHasNoErrors()->assertRedirect(route('senha.trocar'));
        $this->assertAuthenticatedAs($conta);
        $this->get(route('raiz'))->assertRedirect(route('senha.trocar'));

        Livewire::test(TrocarSenha::class)->set('senha', 'SenhaNova2026')->set('senha_confirmation', 'SenhaNova2026')->call('salvar')
            ->assertHasNoErrors()->assertRedirect(route('raiz'));
        auth()->user()->refresh(); // numa requisição de verdade a conta é lida de novo do banco
        $this->get(route('raiz'))->assertOk();
    }

    public function test_conta_fora_da_citec_nao_fica_na_tela_de_troca_de_senha(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $ana->forceFill(['trocar_senha' => true])->save();
        $this->actingAs($ana);

        $this->get(route('senha.trocar'))->assertRedirect(route('raiz'));
        $this->get(route('raiz'))->assertOk();
    }
}
