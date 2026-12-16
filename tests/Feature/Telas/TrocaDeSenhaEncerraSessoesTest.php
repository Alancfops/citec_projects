<?php

namespace Tests\Feature\Telas;

use App\Livewire\Entrar;
use App\Livewire\TrocarSenha;
use App\Mail\CodigoRecuperacao;
use App\Models\Usuario;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

// Auditoria de 16/12/2026: trocar a senha (primeiro acesso ou "esqueci a senha") derruba as outras sessões da
// conta (middleware AuthenticateSession: a sessão guarda a marca da senha e cai quando ela muda); a sessão de
// quem trocou continua.
class TrocaDeSenhaEncerraSessoesTest extends TestCase
{
    private const SENHA_NOVA = 'NovaSenha2026';

    private function parceiro(): Usuario
    {
        return Usuario::porEmail('contato@parceiro.com.br'); // externa, já com a senha trocada
    }

    // Uma sessão aberta em outro navegador: depois de uma página, ela guarda a marca da senha atual. Devolve os
    // dados dela (os testes têm uma sessão só; voltarASessao() a restaura).
    private function abrirSessao(Usuario $conta): array
    {
        $this->actingAs($conta)->get('/')->assertOk();

        return session()->all();
    }

    // Volta a uma sessão (a dada, ou a atual) numa requisição nova: a conta é lida de novo do banco.
    private function voltarASessao(Usuario $conta, ?array $sessao = null)
    {
        if ($sessao !== null) {
            $this->flushSession();
            $this->withSession($sessao);
        }

        return $this->actingAs($conta->fresh())->get('/');
    }

    public function test_senha_trocada_em_outro_lugar_derruba_a_sessao_aberta(): void
    {
        $conta = $this->parceiro();
        $outra = $this->abrirSessao($conta);

        $conta->fresh()->definirSenha(self::SENHA_NOVA);

        $this->voltarASessao($conta, $outra)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_esqueci_a_senha_derruba_a_sessao_aberta(): void
    {
        Mail::fake();
        $conta = $this->parceiro();
        $outra = $this->abrirSessao($conta);
        $this->flushSession(); // a troca acontece em outro navegador

        $conta->enviarCodigoRecuperacao();
        $codigo = Mail::sent(CodigoRecuperacao::class)->last()->codigo;
        $this->sairDaConta();
        Livewire::test(Entrar::class)->set('email', $conta->email)->set('etapa', 'nova-senha')->set('codigo', $codigo)
            ->set('novaSenha', self::SENHA_NOVA)->set('novaSenha_confirmation', self::SENHA_NOVA)->call('salvarNovaSenha')
            ->assertRedirect(route('raiz'));
        $this->voltarASessao($conta)->assertOk(); // quem trocou continua

        $this->voltarASessao($conta, $outra)->assertRedirect(route('login'));
    }

    public function test_quem_troca_no_primeiro_acesso_continua_dentro(): void
    {
        $conta = $this->parceiro();
        $conta->forceFill(['trocar_senha' => true])->save();
        $this->actingAs($conta)->get(route('senha.trocar'))->assertOk();

        Livewire::test(TrocarSenha::class)->set('senha', self::SENHA_NOVA)->set('senha_confirmation', self::SENHA_NOVA)
            ->call('salvar')->assertRedirect(route('raiz'));

        $this->voltarASessao($conta)->assertOk();
        $this->assertAuthenticatedAs($conta);
    }

    public function test_conta_academica_sem_senha_nao_e_afetada(): void
    {
        $ana = Usuario::porEmail('ana.souza@cesmac.edu.br');
        $ana->forceFill(['password' => null])->save();

        $sessao = $this->abrirSessao($ana);
        $this->voltarASessao($ana, $sessao)->assertOk();
    }
}
