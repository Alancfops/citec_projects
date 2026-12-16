<?php

namespace App\Providers;

use App\Http\Middleware\VerificarConta;
use App\Models\Usuario;
use App\Support\PreviaAcessos;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        // Gerenciar usuários: só o perfil CITEC (não é mais permissão configurável).
        Gate::define('gerenciar-usuarios', fn (Usuario $usuario) => $usuario->podeGerenciarUsuarios());
        Gate::define('usuarios', fn (Usuario $usuario) => $usuario->podeGerenciarUsuarios());
        // Hash (balanço interno dos concluídos: ver, gravar, coluna da planilha, filtro "Concluídos sem hash") e
        // matrículas (o "Acesso CESMAC" do projeto, dado pessoal: formulário, painel, importação e exportação): só o
        // perfil CITEC desde 16/12/2026, à parte do editar_projetos (a Professora de TCC edita sem ver nenhum dos dois).
        Gate::define('hash', fn (Usuario $usuario) => $usuario->ehCitec());
        Gate::define('matriculas', fn (Usuario $usuario) => $usuario->ehCitec());
        // Modo apresentação (TV do setor): só o perfil CITEC.
        Gate::define('apresentar', fn (Usuario $usuario) => $usuario->ehCitec());
        // Painel de dados: por ora só o perfil CITEC; a sidebar usa @can('ver_painel_dados').
        Gate::define('ver_painel_dados', fn (Usuario $usuario) => $usuario->ehCitec());
        // Publicações (lojas, web e registro no INPI dos concluídos): só o perfil CITEC, inclusive a exportação.
        Gate::define('ver_publicacoes', fn (Usuario $usuario) => $usuario->ehCitec());

        // Quem volta pelo cookie do "Lembre de mim" também conta como acesso. O guard só refaz a sessão pelo
        // cookie (e dispara o Login com viaRemember) uma vez; depois o usuário vem da sessão. Os logins explícitos
        // (senha, SSO) já registram o acesso por conta própria.
        Event::listen(Login::class, function (Login $evento) {
            $guard = Auth::guard($evento->guard);
            if ($guard instanceof SessionGuard && $guard->viaRemember() && $evento->user instanceof Usuario) {
                $evento->user->registrarAcesso();
            }
        });

        // As ações do Livewire passam pela mesma verificação da conta que a página.
        Livewire::addPersistentMiddleware([VerificarConta::class]);

        // Em produção as URLs geradas (links dos e-mails, retorno do SSO) saem do APP_URL, nunca do Host da
        // requisição, que pode ser forjado (host header poisoning).
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
            if (str_starts_with(config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
        }
    }
}
