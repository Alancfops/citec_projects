<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Em produção o app fica atrás de Cloudflare → Traefik (Coolify) → nginx do container, e o HTTPS termina
// antes do container. O Laravel precisa acreditar no X-Forwarded-Proto para gerar URLs https (e as URLs
// assinadas dos anexos), mas não no X-Forwarded-For (o IP real já vem do nginx) nem no X-Forwarded-Host/Port:
// o Traefik repassa o Host original, e aceitá-los de qualquer origem deixaria forjar o host/porta das URLs
// geradas, inclusive dos links nos e-mails (host header poisoning).
class ProxyReversoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_teste-proxy', fn () => [
            'segura' => request()->isSecure(),
            'url' => url('/projetos'),
            'ip' => request()->ip(),
        ]);
    }

    public function test_requisicao_vinda_do_proxy_em_https_e_tratada_como_segura(): void
    {
        $this->get('http://projetos.citec.exemplo/_teste-proxy', [
            'X-Forwarded-Proto' => 'https',
        ])->assertOk()->assertJson([
            'segura' => true,
            'url' => 'https://projetos.citec.exemplo/projetos',
        ]);
    }

    public function test_x_forwarded_host_forjado_nao_altera_o_host_das_urls(): void
    {
        $resposta = $this->get('http://projetos.citec.exemplo/_teste-proxy', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'atacante.exemplo',
        ])->assertOk();

        $this->assertStringNotContainsString('atacante.exemplo', $resposta->json('url'));
        $this->assertSame('https://projetos.citec.exemplo/projetos', $resposta->json('url'));
    }

    public function test_x_forwarded_port_forjado_nao_altera_a_porta_das_urls(): void
    {
        $this->get('http://projetos.citec.exemplo/_teste-proxy', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '8443',
        ])->assertOk()->assertJson([
            'url' => 'https://projetos.citec.exemplo/projetos',
        ]);
    }

    public function test_x_forwarded_for_nao_altera_o_ip_da_requisicao(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('/_teste-proxy', ['X-Forwarded-For' => '198.51.100.99'])
            ->assertOk()
            ->assertJson(['ip' => '203.0.113.10']);
    }
}
