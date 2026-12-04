<?php

use App\Http\Middleware\VerificarConta;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['conta' => VerificarConta::class]);
        $middleware->redirectUsersTo(fn () => route('raiz')); // quem já entrou e abre o /login
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
