<?php

use App\Http\Middleware\VerificarConta;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['conta' => VerificarConta::class]);
        $middleware->redirectUsersTo(fn () => route('raiz')); // quem já entrou e abre o /login
        // A sessão guarda a marca da senha da conta: trocada a senha, as outras sessões caem na próxima requisição
        // (inclusive as ações do Livewire, que passam pelo grupo web). Conta sem senha (acadêmica) não é afetada.
        $middleware->web(append: AuthenticateSession::class);
        // Atrás do proxy (Cloudflare → Traefik), o HTTPS termina antes do container: aceita só o X-Forwarded-Proto
        // para gerar URLs https (a porta padrão 443 sai sozinha). Como `at: '*'` aceita os cabeçalhos de qualquer
        // origem, ficam de fora: o X-Forwarded-For (falsificaria o IP e burlaria os limites de tentativa do login;
        // o IP real já vem no REMOTE_ADDR: o Caddy o tira do CF-Connecting-IP, ver Caddyfile) e o
        // X-Forwarded-Host/Port (forjariam o host/porta das URLs geradas, inclusive dos links nos e-mails — o
        // Traefik já repassa o Host original).
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
