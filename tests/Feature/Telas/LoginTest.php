<?php

namespace Tests\Feature\Telas;

use App\Livewire\Entrar;
use Livewire\Livewire;
use Tests\TestCase;

// Tela de login (prévia, 26/10/2026): ainda não há usuários nem bloqueio das páginas. O "Sair" do menu
// leva para cá e um acesso temporário (citec / 12345) volta para o semestre vigente.
class LoginTest extends TestCase
{
    public function test_tela_de_login_tem_cartao_com_usuario_senha_e_olhinho(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $cartao = $this->assertSeletor($html, 'form#cartao-login', 1);
        $this->assertSame(1, $cartao->filter('input#usuario')->count());
        $this->assertSame('password', $cartao->filter('input#senha')->attr('type'));
        $this->assertSame(1, $cartao->filter('button#mostrar-senha[aria-pressed]')->count());
        $this->assertStringContainsString('Fale com o admin', $cartao->text());
        $this->assertSeletor($html, 'a[href*="cadastro"], a[href*="registrar"]', 0, 'quem dá acesso é o admin');
        $this->assertSeletor($html, 'main button#alternar-tema', 1);
    }

    public function test_cesmaquinho_tem_todas_as_poses_e_a_estampa_so_no_computador(): void
    {
        $html = $this->get(route('login'))->getContent();

        // As reações do cartão usam 7 poses ("espiando" com a senha à mostra); "sentado" e "olhos fechados"
        // só aparecem na estampa.
        $poses = $this->assertSeletor($html, '#cesmaquinho img[data-pose]', 7)->each(fn ($img) => $img->attr('data-pose'));
        $this->assertEqualsCanonicalizing(['olhos-abertos', 'acenando', 'tapando-olhos', 'espiando', 'piscando', 'maos-na-cintura', 'sono'], $poses);
        foreach ($poses as $pose) {
            $this->assertFileExists(public_path("cesmaquinho/{$pose}.webp"));
        }

        $lado = $this->assertSeletor($html, '#lado-login', 1);
        $this->assertStringContainsString('max-md:hidden', $lado->attr('class'), 'no celular só o cartão e o Cesmaquinho');
        $estampa = array_unique($lado->filter('.estampa-login img')->each(fn ($img) => basename($img->attr('src'))));
        $this->assertCount(8, $estampa);
        foreach ($estampa as $arquivo) {
            $this->assertFileExists(public_path("cesmaquinho/{$arquivo}"));
        }
    }

    public function test_campos_vazios_dao_erro(): void
    {
        Livewire::test(Entrar::class)->call('entrar')
            ->assertHasErrors(['usuario' => 'required', 'senha' => 'required'])
            ->assertDispatched('login-erro')
            ->assertNoRedirect();
    }

    public function test_usuario_ou_senha_errados_dao_erro(): void
    {
        Livewire::test(Entrar::class)->set('usuario', 'citec')->set('senha', '00000')->call('entrar')
            ->assertHasErrors('senha')
            ->assertSee('Usuário ou senha incorretos.')
            ->assertDispatched('login-erro')
            ->assertNoRedirect();
    }

    public function test_acesso_temporario_volta_para_o_semestre_vigente(): void
    {
        Livewire::test(Entrar::class)->set('usuario', ' CITEC ')->set('senha', '12345')->call('entrar')
            ->assertHasNoErrors()
            ->assertRedirect(route('raiz'));
    }

    public function test_sair_do_menu_lateral_leva_para_o_login(): void
    {
        $sair = $this->assertSeletor($this->get('/')->getContent(), '#conta-menu a', 1, '/Sair/');
        $this->assertSame(route('login'), $sair->attr('href'));
    }
}
