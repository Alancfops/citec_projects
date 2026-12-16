<?php

namespace Tests;

use App\Models\Projeto;
use App\Models\Quadro;
use App\Models\Usuario;
use Database\Seeders\DadosExemploSeeder;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Normalizer;
use Symfony\Component\DomCrawler\Crawler;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    // Cada teste começa com os mesmos dados de exemplo do `make db-setup` (2 quadros, 16 projetos).
    protected bool $seed = true;

    protected string $seeder = DadosExemploSeeder::class;

    protected function setUp(): void
    {
        // Data fixa (antes dos dados de exemplo serem gravados): o semestre vigente vem do calendário,
        // e os dados de exemplo são de 2026.1 e 2026.2.
        Carbon::setTestNow(Carbon::create(2026, 10, 15, 10));
        parent::setUp();
        $this->withoutVite(); // os testes não dependem do CSS compilado
        $this->entrarComo('citec@cesmac.edu.br'); // as telas pedem login; quem testa o login sai antes
    }

    // Trocar de conta no meio do teste é como entrar por outro navegador: a marca da senha que a sessão guarda
    // (AuthenticateSession) é da conta anterior e derrubaria a nova.
    public function actingAs(UserContract $user, $guard = null)
    {
        if ($this->app['auth']->guard($guard)->user()?->isNot($user)) {
            $this->app['session']->forget('password_hash_'.($guard ?? $this->app['auth']->getDefaultDriver()));
        }

        return parent::actingAs($user, $guard);
    }

    protected function entrarComo(string $email): Usuario
    {
        $usuario = Usuario::porEmail($email);
        $this->actingAs($usuario);

        return $usuario;
    }

    protected function sairDaConta(): void
    {
        $this->app['auth']->forgetGuards();
    }

    protected function projetoChamado(string $nome): Projeto
    {
        return Projeto::where('nome', $nome)->firstOrFail();
    }

    protected function quadroDoSemestre(string $semestre): Quadro
    {
        return Quadro::where('semestre', $semestre)->firstOrFail();
    }

    // Referência em PHP para conferir a ordenação feita no banco (sem acento, minúsculas).
    protected function normalizar(?string $texto): string
    {
        $semAcento = preg_replace('/\p{Mn}/u', '', Normalizer::normalize((string) $texto, Normalizer::FORM_D));

        return mb_strtolower(trim($semAcento));
    }

    protected function apagarTudo(): void
    {
        Projeto::query()->delete();
        Quadro::query()->delete();
    }

    /**
     * Confere o HTML por seletor CSS (como o assert_select do Rails): quantos elementos casam e,
     * opcionalmente, se o texto de algum deles bate com $texto (string exata ou regex /.../).
     */
    protected function assertSeletor(string $html, string $seletor, ?int $quantidade = null, ?string $texto = null): Crawler
    {
        $encontrados = (new Crawler($html))->filter($seletor);

        if ($texto !== null) {
            $casa = fn (string $conteudo) => str_starts_with($texto, '/') ? preg_match($texto, $conteudo) === 1 : trim($conteudo) === $texto;
            $encontrados = $encontrados->reduce(fn (Crawler $no) => $casa($no->text('', false)));
        }

        if ($quantidade === null) {
            $this->assertGreaterThan(0, $encontrados->count(), "Nenhum elemento para \"{$seletor}\"".($texto ? " com texto {$texto}" : ''));
        } else {
            $this->assertSame($quantidade, $encontrados->count(), "Quantidade errada para \"{$seletor}\"".($texto ? " com texto {$texto}" : ''));
        }

        return $encontrados;
    }
}
