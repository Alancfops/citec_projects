<?php

namespace Tests\Feature;

use App\Mail\SenhaTemporaria;
use App\Models\Usuario;
use App\Providers\AppServiceProvider;
use App\Support\SsoCesmac;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Host header poisoning: em produção as URLs geradas (link do e-mail de senha temporária, retorno do SSO
// sem SSO_CESMAC_REDIRECT_URI) saem sempre da raiz do APP_URL, nunca do Host da requisição, que pode ser
// forjado (acesso direto ao container, proxy mal configurado). Em local/testing nada muda.
class UrlRaizProducaoTest extends TestCase
{
    private const APP_URL = 'https://projetos.citec.exemplo';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => self::APP_URL, 'services.sso_cesmac.redirect_uri' => null]);

        Route::get('/_teste-url', fn () => [
            'login' => route('login'),
            'email' => (new SenhaTemporaria(Usuario::firstOrFail(), 'ABC12345'))->render(),
            'sso' => app(SsoCesmac::class)->urlDeAutorizacao('estado', 'verificador'),
        ]);
    }

    // O boot do provider já rodou em "testing"; roda de novo com o ambiente de produção.
    private function emProducao(): void
    {
        $this->app['env'] = 'production';
        $this->app->getProvider(AppServiceProvider::class)->boot();
    }

    private function requisicaoComHostForjado(): array
    {
        return $this->get('http://atacante.exemplo/_teste-url')->assertOk()->json();
    }

    public function test_em_producao_route_login_usa_o_host_do_app_url(): void
    {
        $this->emProducao();

        $this->assertSame(self::APP_URL.'/login', $this->requisicaoComHostForjado()['login']);
    }

    public function test_em_producao_link_do_email_de_senha_temporaria_usa_o_host_do_app_url(): void
    {
        $this->emProducao();

        $email = $this->requisicaoComHostForjado()['email'];

        $this->assertStringContainsString('href="'.self::APP_URL.'/login"', $email);
        $this->assertStringNotContainsString('atacante.exemplo', $email);
    }

    public function test_em_producao_retorno_do_sso_sem_redirect_uri_usa_o_host_do_app_url(): void
    {
        $this->emProducao();

        $sso = $this->requisicaoComHostForjado()['sso'];

        $this->assertStringContainsString(urlencode(self::APP_URL.'/login/cesmac/retorno'), $sso);
        $this->assertStringNotContainsString('atacante.exemplo', $sso);
    }

    public function test_em_producao_app_url_https_forca_https_mesmo_em_requisicao_http(): void
    {
        $this->emProducao();

        $this->assertStringStartsWith('https://', $this->get('http://projetos.citec.exemplo/_teste-url')->json('login'));
    }

    public function test_fora_de_producao_as_urls_seguem_o_host_da_requisicao(): void
    {
        $this->app->getProvider(AppServiceProvider::class)->boot();

        $this->assertSame('http://atacante.exemplo/login', $this->requisicaoComHostForjado()['login']);
    }
}
