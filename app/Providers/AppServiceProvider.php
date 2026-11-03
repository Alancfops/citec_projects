<?php

namespace App\Providers;

use App\Http\Middleware\VerificarConta;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Por enquanto a única permissão conferida de verdade (as outras vêm depois).
        Gate::define('gerenciar-usuarios', fn (Usuario $usuario) => $usuario->podeGerenciarUsuarios());

        // As ações do Livewire passam pela mesma verificação da conta que a página.
        Livewire::addPersistentMiddleware([VerificarConta::class]);
    }
}
