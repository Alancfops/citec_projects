<?php

namespace App\Providers;

use App\Http\Middleware\VerificarConta;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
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
        // Cada permissão do catálogo é um Gate com o mesmo nome (ex.: @can('editar_projetos')).
        foreach (array_keys(PreviaAcessos::PERMISSOES) as $permissao) {
            Gate::define($permissao, fn (Usuario $usuario) => $usuario->pode($permissao));
        }
        Gate::define('mudar-etapa', fn (Usuario $usuario, string $etapa) => $usuario->podeMudarEtapa($etapa));
        Gate::define('gerenciar-usuarios', fn (Usuario $usuario) => $usuario->podeGerenciarUsuarios());
        // Abrir um anexo: quem vê o quadro ou o registro (os dois mostram a janela do projeto).
        Gate::define('ver_projetos', fn (Usuario $usuario) => $usuario->pode('ver_quadro') || $usuario->pode('ver_registro'));
        // Modo apresentação (TV do setor): só o perfil CITEC.
        Gate::define('apresentar', fn (Usuario $usuario) => $usuario->ehCitec());
        // Painel de dados (rascunho de 24/11/2026): por ora só o perfil CITEC; a sidebar usa @can('ver_painel_dados').
        Gate::define('ver_painel_dados', fn (Usuario $usuario) => $usuario->ehCitec());

        // As ações do Livewire passam pela mesma verificação da conta que a página.
        Livewire::addPersistentMiddleware([VerificarConta::class]);
    }
}
