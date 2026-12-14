<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Em produção o app fica atrás de Cloudflare → Traefik (Coolify) → nginx do container, e o HTTPS termina
// antes do container. O Laravel precisa acreditar no X-Forwarded-Proto/Host/Port para gerar URLs https
// (e as URLs assinadas dos anexos), mas não no X-Forwarded-For: o IP real já vem do nginx.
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
        $this->get('http://localhost/_teste-proxy', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'projetos.citec.exemplo',
            'X-Forwarded-Port' => '443',
        ])->assertOk()->assertJson([
            'segura' => true,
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
