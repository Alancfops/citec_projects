<?php

namespace Tests\Feature\Telas;

use App\Livewire\Entrar;
use App\Livewire\TrocarSenha;
use App\Livewire\UsuariosPermissoes;
use App\Mail\CodigoRecuperacao;
use App\Mail\SenhaTemporaria;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Cookie as CookieHttp;
use Tests\TestCase;

// "Lembrar de mim" (16/12/2026): marcado, o login fica num cookie de 30 dias (o remember_token da conta),
// além da sessão. Sair, desativar, excluir a conta ou trocar a senha derrubam esse cookie.
class LembrarDeMimTest extends TestCase
{
    private const DIAS = 30;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sairDaConta();
        Cookie::flushQueuedCookies();
    }

    private function nomeDoCookie(): string
    {
        return Auth::guard('web')->getRecallerName();
    }

    private function cookieNaFila(): ?CookieHttp
    {
        return Cookie::queued($this->nomeDoCookie());
    }

    // O cookie que o "lembrar de mim" deixa no navegador (id|remember_token|marca da senha).
    private function cookieDe(Usuario $usuario): array
    {
        if (! $usuario->remember_token) {
            $usuario->forceFill(['remember_token' => Str::random(60)])->save();
        }

        return [$this->nomeDoCookie() => $usuario->id.'|'.$usuario->remember_token.'|'.Auth::guard('web')->hashPasswordForCookie($usuario->getAuthPassword())];
    }

    // Um navegador novo (sem a sessão) que só traz o cookie.
    private function voltarSoComOCookie(array $cookie)
    {
        $this->sairDaConta();
        $this->flushSession();

        return $this->withCookies($cookie)->get(route('raiz'));
    }

    // --- Tela ---

    // "Lembre de mim" fica na linha do "Esqueceu a senha?", logo abaixo do botão Entrar, sem aviso; a label é
    // clicável. O botão "Entrar com CESMAC" continua abaixo do "ou" e troca o href para ?lembrar=1 enquanto a
    // caixa estiver marcada.
    public function test_tela_de_entrar_tem_a_caixa_para_os_dois_jeitos(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertSeletor($html, 'label[for=lembrar] input#lembrar[type=checkbox][wire\:model=lembrar]', 1);
        $this->assertSeletor($html, 'label[for=lembrar]', 1, '/^\s*Lembre de mim\s*$/');
        $this->assertSeletor($html, '#lembrar-explica', 0);
        $this->assertSeletor($html, '#cartao-login button[type=submit] + div label[for=lembrar] + button[wire\:click=esqueciSenha]', 1);
        $cesmac = $this->assertSeletor($html, 'a#entrar-cesmac', 1);
        $this->assertSeletor($html, '#entrar-cesmac ~ * #lembrar, #entrar-cesmac ~ #lembrar', 0);
        $this->assertSame(route('login.cesmac'), $cesmac->attr('href'));
        $this->assertStringContainsString('$wire.lembrar', $cesmac->attr('x-bind:href'));
        $this->assertStringContainsString('lembrar=1', $cesmac->attr('x-bind:href'));
    }

    public function test_senha_nova_do_esqueci_tambem_tem_a_caixa(): void
    {
        $html = Livewire::test(Entrar::class)->set('etapa', 'nova-senha')->set('lembrar', true)->html();

        $this->assertSeletor($html, '#cartao-nova-senha input#lembrar[wire\:model=lembrar]', 1);
        $this->assertSeletor($html, '#cartao-nova-senha label[for=lembrar]', 1, '/^\s*Lembre de mim\s*$/');
    }

    // --- E-mail e senha ---

    public function test_lembrar_comeca_desmarcado_e_sem_ele_nao_ha_cookie(): void
    {
        Livewire::test(Entrar::class)->assertSet('lembrar', false, true)
            ->set('email', 'citec@cesmac.edu.br')->set('senha', Usuario::SENHA_EXEMPLO)->call('entrar')->assertRedirect(route('raiz'));

        $this->assertAuthenticated();
        $this->assertNull($this->cookieNaFila());
    }

    public function test_lembrar_marcado_deixa_o_cookie_de_30_dias(): void
    {
        Livewire::test(Entrar::class)->set('email', 'citec@cesmac.edu.br')->set('senha', Usuario::SENHA_EXEMPLO)->set('lembrar', true)->call('entrar')
            ->assertRedirect(route('raiz'));

        $cookie = $this->cookieNaFila();
        $citec = Usuario::porEmail('citec@cesmac.edu.br');
        $this->assertNotNull($cookie);
        $this->assertNotNull($citec->remember_token);
        $this->assertStringStartsWith($citec->id.'|'.$citec->remember_token.'|', $cookie->getValue());
        $this->assertSame(Carbon::now()->addDays(self::DIAS)->getTimestamp(), $cookie->getExpiresTime());
    }

    public function test_lembrar_vale_no_esqueci_a_senha(): void
    {
        Mail::fake();
        $tela = Livewire::test(Entrar::class)->set('email', 'citec@cesmac.edu.br')->set('lembrar', true)->call('esqueciSenha')->call('enviarCodigo');
        $codigo = Mail::sent(CodigoRecuperacao::class)->first()->codigo;

        $tela->set('codigo', $codigo)->call('conferirCodigo')
            ->set('novaSenha', 'NovaSenha2026')->set('novaSenha_confirmation', 'NovaSenha2026')->call('salvarNovaSenha')
            ->assertRedirect(route('raiz'));

        $this->assertNotNull($this->cookieNaFila());
    }

    // Quem entrou com "lembrar" e a senha temporária cria a própria: o cookie é refeito com a senha nova
    // (o antigo, com a marca da senha temporária, deixaria de valer).
    public function test_troca_obrigatoria_de_senha_refaz_o_cookie_de_quem_pediu_para_lembrar(): void
    {
        Mail::fake();
        $conta = Usuario::criarComSenhaTemporaria(['nome' => 'Bruno Alves', 'email' => 'bruno.alves@parceiro.com', 'perfil' => 'design']);
        $cookie = $this->cookieDe($conta);
        $this->actingAs($conta);

        Livewire::withCookies($cookie)->test(TrocarSenha::class)
            ->set('senha', 'Senha2026')->set('senha_confirmation', 'Senha2026')->call('salvar')->assertRedirect(route('raiz'));

        $novo = $this->cookieNaFila();
        $conta->refresh();
        $this->assertNotNull($novo);
        $this->assertSame($conta->id.'|'.$conta->remember_token.'|'.Auth::guard('web')->hashPasswordForCookie($conta->password), $novo->getValue());
    }

    public function test_troca_obrigatoria_de_senha_sem_lembrar_nao_cria_cookie(): void
    {
        Mail::fake();
        $conta = Usuario::criarComSenhaTemporaria(['nome' => 'Bruno Alves', 'email' => 'bruno.alves@parceiro.com', 'perfil' => 'design']);
        $this->actingAs($conta);

        Livewire::test(TrocarSenha::class)->set('senha', 'Senha2026')->set('senha_confirmation', 'Senha2026')->call('salvar')->assertRedirect(route('raiz'));

        $this->assertNull($this->cookieNaFila());
        Mail::assertSent(SenhaTemporaria::class);
    }

    // --- O cookie deixa de valer ---

    public function test_cookie_sozinho_entra(): void
    {
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br');

        $this->voltarSoComOCookie($this->cookieDe($julia))->assertOk();

        $this->assertAuthenticatedAs($julia);
    }

    // Voltar pelo cookie conta como acesso (uma vez, quando a sessão é refeita; não a cada página).
    public function test_voltar_pelo_cookie_registra_o_ultimo_acesso_uma_vez_por_sessao(): void
    {
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br');
        $julia->forceFill(['ultimo_acesso_em' => Carbon::now()->subDays(10)])->save();
        $cookie = $this->cookieDe($julia);

        $this->voltarSoComOCookie($cookie)->assertOk();
        $this->assertTrue(Carbon::now()->equalTo($julia->refresh()->ultimo_acesso_em));

        $this->travel(5)->minutes();
        $this->withCookies($cookie)->get(route('raiz'))->assertOk();
        $this->assertTrue(Carbon::now()->subMinutes(5)->equalTo($julia->refresh()->ultimo_acesso_em));
    }

    public function test_desativar_a_conta_derruba_quem_entrou_com_lembrar(): void
    {
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br');
        $cookie = $this->cookieDe($julia);
        $this->entrarComo('citec@cesmac.edu.br');

        Livewire::test(UsuariosPermissoes::class)->call('alternarAtivo', $julia->id);

        $this->voltarSoComOCookie($cookie)->assertRedirect(route('login'));
        $this->assertGuest();

        // Reativada, o cookie antigo continua sem valer (o remember_token foi trocado).
        $julia->refresh()->update(['ativo' => true]);
        $this->voltarSoComOCookie($cookie)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_excluir_a_conta_derruba_quem_entrou_com_lembrar(): void
    {
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br');
        $cookie = $this->cookieDe($julia);
        $julia->delete();

        $this->voltarSoComOCookie($cookie)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_trocar_a_senha_derruba_o_cookie_dos_outros_aparelhos(): void
    {
        $citec = Usuario::porEmail('citec@cesmac.edu.br');
        $cookie = $this->cookieDe($citec);

        $citec->definirSenha('OutraSenha2026');

        $this->voltarSoComOCookie($cookie)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sair_derruba_o_cookie(): void
    {
        $julia = Usuario::porEmail('julia.ramos@cesmac.edu.br');
        $cookie = $this->cookieDe($julia);
        $this->voltarSoComOCookie($cookie)->assertOk();

        $this->withCookies($cookie)->post(route('sair'));

        $this->voltarSoComOCookie($cookie)->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
