<?php

namespace Tests\Feature\Telas;

use App\Livewire\ConfirmacoesCliente;
use App\Models\ConfirmacaoCliente;
use App\Models\Projeto;
use App\Models\Usuario;
use Livewire\Livewire;
use Tests\TestCase;

// Confirmações do cliente (16/11/2026): a professora cliente confirma, no projeto dela, que validou o
// protótipo e que libera o projeto para apresentação. É definitivo para ela; só a CITEC desfaz. Cada
// confirmação vira um selo no projeto e um recado; as etapas não mudam.
class ConfirmacoesClienteTest extends TestCase
{
    private Projeto $projeto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->projeto = $this->projetoChamado('Biomedcells 2.0');
        $this->projeto->update(['logins_texto' => 'ana.cliente, 2021104455']);
    }

    private function entrarComoCliente(string $perfil = 'cliente', string $login = 'ana.cliente'): Usuario
    {
        $usuario = Usuario::criar(['nome' => 'Ana Cliente', 'perfil' => $perfil, 'login_cesmac' => $login]);
        $this->actingAs($usuario);

        return $usuario;
    }

    private function tela()
    {
        return Livewire::test(ConfirmacoesCliente::class, ['projeto' => $this->projeto]);
    }

    // --- Modelo ---

    public function test_confirmar_registra_quem_e_quando_e_deixa_recado(): void
    {
        $cliente = $this->entrarComoCliente();
        $etapasAntes = $this->projeto->etapas()->pluck('estado', 'nome')->all();

        $this->projeto->confirmarPeloCliente('prototipo', $cliente);

        $confirmacao = $this->projeto->confirmacoesCliente()->where('tipo', 'prototipo')->first();
        $this->assertSame($cliente->id, $confirmacao->usuario_id);
        $this->assertSame('Ana Cliente', $confirmacao->autor);
        $this->assertNotNull($confirmacao->created_at);
        $recado = $this->projeto->recados()->latest('id')->first();
        $this->assertSame('Validei o protótipo.', $recado->texto);
        $this->assertSame('Cliente', $recado->equipe);
        $this->assertSame($etapasAntes, $this->projeto->etapas()->pluck('estado', 'nome')->all(), 'as etapas não mudam');
    }

    public function test_confirmar_de_novo_nao_duplica_nem_repete_o_recado(): void
    {
        $cliente = $this->entrarComoCliente();
        $this->projeto->confirmarPeloCliente('apresentacao', $cliente);
        $recados = $this->projeto->recados()->count();

        $this->projeto->confirmarPeloCliente('apresentacao', $cliente);

        $this->assertSame(1, $this->projeto->confirmacoesCliente()->count());
        $this->assertSame($recados, $this->projeto->recados()->count());
    }

    public function test_tipo_desconhecido_e_recusado(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->projeto->confirmarPeloCliente('outra', $this->entrarComoCliente());
    }

    // --- Tela: o cliente ---

    public function test_cliente_confirma_com_pergunta_de_certeza(): void
    {
        $this->entrarComoCliente();

        $html = $this->tela()->html();
        $botao = $this->assertSeletor($html, 'button[wire\:click="confirmar(\'prototipo\')"]', 1, '/Validei o protótipo/');
        $this->assertStringContainsString('não vai poder desfazer', $botao->attr('data-confirmar'));
        $this->assertSeletor($html, 'button[wire\:click="confirmar(\'apresentacao\')"]', 1, '/Liberar para apresentação/');

        $tela = $this->tela()->call('confirmar', 'prototipo')->assertDispatched('recados-alterados');

        $this->assertTrue($this->projeto->confirmacoesCliente()->where('tipo', 'prototipo')->exists());
        $this->assertSeletor($tela->html(), 'button[wire\:click="confirmar(\'prototipo\')"]', 0);
        $this->assertSeletor($tela->html(), '[data-confirmacao=prototipo]', 1, '/Ana Cliente/');
        $this->assertSeletor($tela->html(), '[wire\:click^=desfazer]', 0); // o cliente não desfaz
    }

    public function test_cliente_nao_desfaz(): void
    {
        $this->projeto->confirmarPeloCliente('prototipo', $this->entrarComoCliente());

        $this->tela()->call('desfazer', 'prototipo')->assertForbidden();
        $this->assertTrue($this->projeto->confirmacoesCliente()->exists());
    }

    public function test_cliente_de_outro_projeto_nao_confirma(): void
    {
        $this->entrarComoCliente(login: 'outra.cliente');

        $this->tela()->call('confirmar', 'prototipo')->assertForbidden();
        $this->assertFalse($this->projeto->confirmacoesCliente()->exists());
    }

    public function test_so_o_perfil_cliente_confirma(): void
    {
        $this->entrarComoCliente('desenvolvedor', '2021104455');
        $this->assertSeletor($this->tela()->html(), '[wire\:click^=confirmar]', 0);
        $this->tela()->call('confirmar', 'prototipo')->assertForbidden();

        $this->entrarComo('citec@cesmac.edu.br');
        $this->assertSeletor($this->tela()->html(), '[wire\:click^=confirmar]', 0);
        $this->tela()->call('confirmar', 'prototipo')->assertForbidden();

        $this->assertFalse($this->projeto->confirmacoesCliente()->exists());
    }

    // --- Tela: a CITEC e a equipe ---

    public function test_equipe_ve_aguardando_o_cliente(): void
    {
        $this->entrarComo('citec@cesmac.edu.br');

        $html = $this->tela()->html();

        $this->assertSeletor($html, '[data-confirmacao=prototipo]', 1, '/Aguardando o cliente/');
        $this->assertSeletor($html, '[data-confirmacao=apresentacao]', 1, '/Aguardando o cliente/');
    }

    public function test_citec_desfaz_com_confirmacao_e_recado(): void
    {
        $this->projeto->confirmarPeloCliente('apresentacao', $this->entrarComoCliente());
        $this->entrarComo('citec@cesmac.edu.br');

        $botao = $this->assertSeletor($this->tela()->html(), 'button[wire\:click="desfazer(\'apresentacao\')"]', 1);
        $this->assertNotNull($botao->attr('data-confirmar'));
        $this->tela()->call('desfazer', 'apresentacao')->assertDispatched('recados-alterados');

        $this->assertFalse($this->projeto->confirmacoesCliente()->exists());
        $recado = $this->projeto->recados()->latest('id')->first();
        $this->assertSame('Desfez a confirmação do cliente: Liberado para apresentação.', $recado->texto);
        $this->assertSame('CITEC', $recado->equipe);
    }

    public function test_cartao_aparece_na_coluna_da_direita_do_projeto(): void
    {
        $html = $this->get("/?projeto={$this->projeto->id}")->assertOk()->getContent();

        $this->assertSeletor($html, '[role=dialog] #confirmacoes-cliente', 1, '/Confirmações do cliente/');
    }

    public function test_confirmacao_some_com_o_projeto(): void
    {
        $this->projeto->confirmarPeloCliente('prototipo', $this->entrarComoCliente());

        $this->projeto->delete();

        $this->assertSame(0, ConfirmacaoCliente::count());
    }
}
