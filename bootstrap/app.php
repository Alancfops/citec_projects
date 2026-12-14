<?php

use App\Http\Middleware\VerificarConta;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['conta' => VerificarConta::class]);
        $middleware->redirectUsersTo(fn () => route('raiz')); // quem já entrou e abre o /login
        // Atrás do proxy (Cloudflare → Traefik), o HTTPS termina antes do container: aceita o Proto/Host/Port
        // repassados para gerar URLs https. O X-Forwarded-For fica de fora: o IP real já vem do nginx, e
        // aceitá-lo de qualquer origem deixaria falsificar o IP e burlar os limites de tentativa do login.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
