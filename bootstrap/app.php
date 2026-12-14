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
        // Atrás do proxy (Cloudflare → Traefik), o HTTPS termina antes do container: aceita só o X-Forwarded-Proto
        // para gerar URLs https (a porta padrão 443 sai sozinha). Como `at: '*'` aceita os cabeçalhos de qualquer
        // origem, ficam de fora: o X-Forwarded-For (falsificaria o IP e burlaria os limites de tentativa do login;
        // o IP real já vem do nginx) e o X-Forwarded-Host/Port (forjariam o host/porta das URLs geradas, inclusive
        // dos links nos e-mails — o Traefik já repassa o Host original).
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
