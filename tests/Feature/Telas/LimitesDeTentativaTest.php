<?php

namespace Tests\Feature\Telas;

use App\Livewire\Entrar;
use App\Mail\CodigoRecuperacao;
use App\Models\Usuario;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

// Limites de tentativa da tela de login (auditoria de 16/12/2026). Além do limite por email + IP: por email
// sozinho (quem troca de IP para testar senhas numa conta, ou para pedir códigos) e, no login, por IP sozinho
// (quem testa uma senha em muitas contas). A resposta não muda tendo conta ou não.
class LimitesDeTentativaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->sairDaConta();
    }

    // Ação do Entrar por uma requisição de verdade, vinda do IP dado (o Livewire::test sai sempre de 127.0.0.1).
    // Devolve os erros da tela depois da ação.
    private function chamar(string $ip, array $campos, string $metodo): array
    {
        $snapshot = Livewire::test(Entrar::class)->snapshot;
        $resposta = $this->withServerVariables(['REMOTE_ADDR' => $ip])->withHeaders(['X-Livewire' => 'true'])
            ->postJson(app('livewire')->getUpdateUri(), ['components' => [[
                'snapshot' => json_encode($snapshot), 'updates' => $campos, 'calls' => [['method' => $metodo, 'params' => []]],
            ]]]);
        $resposta->assertOk();

        return json_decode($resposta->json('components.0.snapshot'), true)['memo']['errors'] ?? [];
    }

    private function errarSenha(string $email, string $ip): void
    {
        $this->assertArrayHasKey('senha', $this->chamar($ip, ['email' => $email, 'senha' => 'errada'], 'entrar'));
        $this->sairDaConta();
    }

    private function entrarComSenhaCerta(string $ip): array
    {
        return $this->chamar($ip, ['email' => 'citec@cesmac.edu.br', 'senha' => Usuario::SENHA_EXEMPLO], 'entrar');
    }

    private function pedirCodigo(string $email, string $ip): array
    {
        return $this->chamar($ip, ['email' => $email], 'enviarCodigo');
    }

    public function test_login_bloqueia_o_email_depois_de_10_falhas_de_ips_diferentes(): void
    {
        foreach (range(1, 10) as $vez) {
            $this->errarSenha('citec@cesmac.edu.br', "10.0.0.{$vez}");
        }

        $this->assertStringContainsString('Muitas tentativas', $this->entrarComSenhaCerta('10.0.1.1')['senha'][0] ?? '');
        $this->assertGuest();
    }

    public function test_login_com_9_falhas_espalhadas_ainda_entra(): void
    {
        foreach (range(1, 9) as $vez) {
            $this->errarSenha('citec@cesmac.edu.br', "10.0.0.{$vez}");
        }

        $this->assertSame([], $this->entrarComSenhaCerta('10.0.1.1'));
        $this->assertAuthenticated();
    }

    public function test_login_bloqueia_o_ip_depois_de_30_falhas_em_contas_diferentes(): void
    {
        foreach (range(1, 30) as $vez) {
            $this->errarSenha("pessoa{$vez}@cesmac.edu.br", '10.9.9.9');
        }

        $this->assertStringContainsString('Muitas tentativas', $this->entrarComSenhaCerta('10.9.9.9')['senha'][0] ?? '');
        $this->assertGuest();

        $this->assertSame([], $this->entrarComSenhaCerta('10.9.9.10'));
        $this->assertAuthenticated();
    }

    public function test_codigo_bloqueia_o_email_depois_de_5_pedidos_de_ips_diferentes(): void
    {
        Mail::fake();
        foreach (['citec@cesmac.edu.br', 'ninguem@cesmac.edu.br'] as $email) {
            foreach (range(1, 5) as $vez) {
                $this->assertSame([], $this->pedirCodigo($email, "10.0.2.{$vez}"));
            }

            $this->assertStringContainsString('Você já pediu vários códigos', $this->pedirCodigo($email, '10.0.3.1')['email'][0] ?? '');
        }
        Mail::assertSent(CodigoRecuperacao::class, 5);
    }
}
