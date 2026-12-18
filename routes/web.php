<?php

use App\Http\Controllers\AnexoController;
use App\Http\Controllers\EntrarComoController;
use App\Http\Controllers\ExportacaoController;
use App\Http\Controllers\LoginCesmacController;
use App\Http\Controllers\QuadroController;
use App\Http\Controllers\SairController;
use App\Livewire\ApresentacaoQuadro;
use App\Livewire\Entrar;
use App\Livewire\PainelDados;
use App\Livewire\Publicacoes;
use App\Livewire\QuadroProjetos;
use App\Livewire\TrocarSenha;
use App\Livewire\UsuariosPermissoes;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Login (03/11/2026): entra pelo email acadêmico; "Esqueceu a senha?" fica na mesma tela (código por email).
Route::get('/login', Entrar::class)->middleware('guest')->name('login');
// "Entrar com a conta CESMAC" (SSO da instituição), a entrada de todos menos da CITEC: ida ao SSO e volta
// com o código de autorização.
Route::middleware('guest')->group(function () {
    Route::get('/login/cesmac', [LoginCesmacController::class, 'redirecionar'])->name('login.cesmac');
    // O campus todo sai por um IP só, e aqui o SSO já autenticou a pessoa: o limite é folgado.
    Route::get('/login/cesmac/retorno', [LoginCesmacController::class, 'retorno'])->middleware('throttle:60,1')->name('login.cesmac.retorno');
});
// Só no ambiente local: entra como qualquer conta ativa, sem o SSO. Fora dele responde 404 para todo mundo
// (por isso fica fora do "guest", que redirecionaria antes; o controller faz o papel dele).
Route::post('/login/entrar-como', EntrarComoController::class)->name('login.entrar-como');
Route::post('/sair', SairController::class)->middleware('auth')->name('sair');
// Primeiro acesso: com a senha temporária, só esta tela abre até a pessoa criar a própria senha.
Route::get('/trocar-senha', TrocarSenha::class)->middleware('auth')->name('senha.trocar');

// Todo o resto pede login e conta em dia (ativa e com a senha já trocada). Cada área e ação confere a
// permissão do perfil (can:...); a raiz confere o ver_quadro no QuadroProjetos::mount.
Route::middleware(['auth', 'conta'])->group(function () {
    Route::get('/', QuadroProjetos::class)->name('raiz');
    Route::get('/quadros/{quadro}', QuadroProjetos::class)->middleware('can:ver_quadro')->name('quadros.show');
    Route::post('/quadros', [QuadroController::class, 'store'])->middleware('can:semestres')->name('quadros.store');
    // Modo apresentação (TV): o mural do semestre, só para o perfil CITEC.
    Route::get('/quadros/{quadro}/apresentacao', ApresentacaoQuadro::class)->middleware('can:apresentar')->name('quadros.apresentacao');

    // Painel de dados: números do sistema em gráficos, por ora só para a CITEC.
    Route::middleware('can:ver_painel_dados')->group(function () {
        Route::get('/painel-dados', PainelDados::class)->name('painel-dados');
        Route::get('/painel-dados/exportar/{formato}', [ExportacaoController::class, 'painel'])
            ->whereIn('formato', ['xlsx', 'pdf'])->name('painel-dados.exportar');
    });

    // Publicações: os projetos concluídos e como cada um foi publicado/registrado; só a CITEC.
    Route::middleware('can:ver_publicacoes')->group(function () {
        Route::get('/publicacoes', Publicacoes::class)->name('publicacoes');
        Route::get('/publicacoes/exportar/{formato}', [ExportacaoController::class, 'publicacoes'])
            ->whereIn('formato', ['xlsx', 'pdf'])->name('publicacoes.exportar');
    });

    // Usuários e permissões: as contas são de verdade; os perfis ainda são a prévia.
    Route::get('/usuarios', UsuariosPermissoes::class)->middleware('can:gerenciar-usuarios')->name('usuarios');

    // Endereço antigo da busca geral: hoje ela é o painel de busca sobre o quadro vigente.
    Route::get('/projetos', fn (Request $request) => to_route('raiz', array_filter([
        'painel' => 'busca', 'busca' => $request->string('q')->toString(), 'busca_status' => $request->string('status')->toString(),
    ], fn ($valor) => $valor !== '')))->name('projetos.index');
    // O projeto abre na janela do quadro do semestre dele (o endereço antigo da página própria continua valendo).
    // Projeto fora do que a conta enxerga (Desenvolvedor/Cliente) responde 404, como um que não existe: o endereço
    // não revela que ele existe nem o semestre dele.
    Route::get('/projetos/{projeto}', function (Request $request, Projeto $projeto) {
        abort_unless($projeto->visivelPara($request->user()), 404);

        return to_route('quadros.show', ['quadro' => $projeto->quadro_id, 'projeto' => $projeto->id]);
    })->middleware('can:ver_quadro')->name('projetos.show');

    Route::get('/anexos/{anexo}', [AnexoController::class, 'show'])->middleware('can:ver_quadro')->name('anexos.show');

    Route::get('/quadros/{quadro}/exportar/{formato}', [ExportacaoController::class, 'projetos'])
        ->whereIn('formato', ['csv', 'xlsx', 'pdf'])->middleware('can:exportar')->name('quadros.exportar');
    Route::get('/importacao/modelo.{formato}', [ExportacaoController::class, 'modelo'])
        ->whereIn('formato', ['csv', 'xlsx'])->middleware('can:importar')->name('importacao.modelo');
});
