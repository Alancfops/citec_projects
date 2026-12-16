<?php

namespace Tests\Feature\Telas;

use App\Livewire\Entrar;
use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Livewire\Livewire;
use Tests\TestCase;

// "Entrar como" (10/11/2026): só no ambiente local (make start), para testar o sistema com qualquer conta
// sem passar pelo SSO. Em qualquer outro ambiente a rota responde 404 e a tela não mostra nada.
class EntrarComoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->sairDaConta();
    }

    // Fora do "testing" o Laravel volta a exigir o token CSRF; aqui ele sai do caminho (ver o teste do 419).
    private function noAmbienteLocal(): void
    {
        $this->app['env'] = 'local';
        config(['app.debug' => true]);
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    // Segunda trava (auditoria de 16/12/2026): além do APP_ENV=local, só com APP_DEBUG ligado e pedido vindo da
    // própria máquina (127.0.0.1 ou ::1). Um servidor com o APP_ENV errado não abre a porta sozinho.
    public function test_no_ambiente_local_sem_debug_a_rota_nao_existe(): void
    {
        $this->noAmbienteLocal();
        config(['app.debug' => false]);

        $this->post(route('login.entrar-como'), ['usuario' => $this->id('ana.souza@cesmac.edu.br')])->assertNotFound();
        $this->assertGuest();
        Livewire::test(Entrar::class)->assertViewHas('contasEntrarComo', fn ($contas) => $contas->isEmpty());
    }

    public function test_no_ambiente_local_pedido_de_fora_da_maquina_nao_entra(): void
    {
        $this->noAmbienteLocal();

        $this->withServerVariables(['REMOTE_ADDR' => '192.168.0.20'])
            ->post(route('login.entrar-como'), ['usuario' => $this->id('ana.souza@cesmac.edu.br')])->assertNotFound();
        $this->assertGuest();
    }

    public function test_no_ambiente_local_pedido_pelo_ipv6_da_maquina_entra(): void
    {
        $this->noAmbienteLocal();

        $this->withServerVariables(['REMOTE_ADDR' => '::1'])
            ->post(route('login.entrar-como'), ['usuario' => $this->id('ana.souza@cesmac.edu.br')])->assertRedirect();
        $this->assertAuthenticatedAs(Usuario::porEmail('ana.souza@cesmac.edu.br'));
    }

    private function id(string $email): int
    {
        return Usuario::porEmail($email)->id;
    }

    public function test_fora_do_ambiente_local_a_rota_nao_existe(): void
    {
        $this->assertSame('testing', $this->app->environment());

        $this->post(route('login.entrar-como'), ['usuario' => $this->id('ana.souza@cesmac.edu.br')])->assertNotFound();
        $this->assertGuest();
    }

    public function test_fora_do_ambiente_local_responde_404_tambem_para_quem_ja_entrou(): void
    {
        $this->entrarComo('ana.souza@cesmac.edu.br');

        $this->post(route('login.entrar-como'), ['usuario' => $this->id('citec@cesmac.edu.br')])->assertNotFound();
        $this->assertAuthenticatedAs(Usuario::porEmail('ana.souza@cesmac.edu.br'));
    }

    public function test_fora_do_ambiente_local_a_tela_nao_oferece_contas(): void
    {
        Livewire::test(Entrar::class)->assertViewHas('contasEntrarComo', fn ($contas) => $contas->isEmpty());
    }

    public function test_no_ambiente_local_entra_como_a_conta_escolhida_sem_trocar_senha(): void
    {
        $this->noAmbienteLocal();
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $ana->forceFill(['trocar_senha' => true])->save();
        $citec = Usuario::porEmail('citec@cesmac.edu.br');
        $citec->forceFill(['trocar_senha' => true])->save();

        $this->post(route('login.entrar-como'), ['usuario' => $citec->id])->assertRedirect(route('raiz'));

        $this->assertAuthenticatedAs($citec);
        $this->assertNotNull($citec->fresh()->ultimo_acesso_em);
        $this->get(route('raiz'))->assertOk(); // como no SSO: não passa pela troca de senha
    }

    public function test_no_ambiente_local_a_tela_lista_so_as_contas_ativas(): void
    {
        $this->noAmbienteLocal();

        Livewire::test(Entrar::class)->assertViewHas('contasEntrarComo', function ($contas) {
            $this->assertSame(Usuario::where('ativo', true)->orderBy('nome')->pluck('nome')->all(), $contas->pluck('nome')->all());
            $this->assertNotContains('Pedro Nunes', $contas->pluck('nome')->all());
            $this->assertSame(['id', 'nome', 'perfil'], array_keys($contas->first()->only(['id', 'nome', 'perfil'])));

            return true;
        });
    }

    public function test_no_ambiente_local_conta_desativada_ou_inexistente_nao_entra(): void
    {
        $this->noAmbienteLocal();

        $this->post(route('login.entrar-como'), ['usuario' => $this->id('pedro.nunes@cesmac.edu.br')])->assertNotFound();
        $this->post(route('login.entrar-como'), ['usuario' => 999999])->assertNotFound();
        $this->post(route('login.entrar-como'), ['usuario' => 'abc'])->assertNotFound();
        $this->post(route('login.entrar-como'), ['usuario' => $this->id('ana.souza@cesmac.edu.br').'.5'])->assertNotFound();
        $this->post(route('login.entrar-como'), ['usuario' => [$this->id('ana.souza@cesmac.edu.br')]])->assertNotFound();
        $this->assertGuest();
    }

    public function test_no_ambiente_local_sem_token_csrf_nao_entra(): void
    {
        $this->app['env'] = 'local';

        $this->post(route('login.entrar-como'), ['usuario' => $this->id('ana.souza@cesmac.edu.br')])->assertStatus(419);
        $this->assertGuest();
    }

    public function test_entrar_como_e_so_por_post(): void
    {
        $this->noAmbienteLocal();

        $this->get(route('login.entrar-como', ['usuario' => $this->id('ana.souza@cesmac.edu.br')]))->assertMethodNotAllowed();
        $this->assertGuest();
    }

    public function test_quem_ja_entrou_nao_usa_o_entrar_como(): void
    {
        $this->noAmbienteLocal();
        $this->entrarComo('ana.souza@cesmac.edu.br');

        $this->post(route('login.entrar-como'), ['usuario' => $this->id('citec@cesmac.edu.br')])->assertRedirect(route('raiz'));
        $this->assertAuthenticatedAs(Usuario::porEmail('ana.souza@cesmac.edu.br'));
    }
}
