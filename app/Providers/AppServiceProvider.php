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
        // Permissões conferidas de verdade por enquanto (as outras vêm depois).
        Gate::define('gerenciar-usuarios', fn (Usuario $usuario) => $usuario->podeGerenciarUsuarios());
        // Modo apresentação (TV do setor): só o perfil CITEC.
        Gate::define('apresentar', fn (Usuario $usuario) => $usuario->ehCitec());

        // As ações do Livewire passam pela mesma verificação da conta que a página.
        Livewire::addPersistentMiddleware([VerificarConta::class]);
    }
}
