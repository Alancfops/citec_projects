<?php

use App\Http\Controllers\AnexoController;
use App\Http\Controllers\EntrarComoController;
use App\Http\Controllers\ExportacaoController;
use App\Http\Controllers\FotoHubController;
use App\Http\Controllers\LoginCesmacController;
use App\Http\Controllers\QuadroController;
use App\Http\Controllers\SairController;
use App\Livewire\ApresentacaoQuadro;
use App\Livewire\Entrar;
use App\Livewire\PainelDados;
use App\Livewire\QuadroProjetos;
use App\Livewire\RegistroProjetos;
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
// permissão do perfil (can:...); a raiz manda para o registro quem só vê o registro (QuadroProjetos::mount).
Route::middleware(['auth', 'conta'])->group(function () {
    Route::get('/', QuadroProjetos::class)->name('raiz');
    Route::get('/quadros/{quadro}', QuadroProjetos::class)->middleware('can:ver_quadro')->name('quadros.show');
    Route::post('/quadros', [QuadroController::class, 'store'])->middleware('can:semestres')->name('quadros.store');
    // Modo apresentação (TV): o mural do semestre, só para o perfil CITEC.
    Route::get('/quadros/{quadro}/apresentacao', ApresentacaoQuadro::class)->middleware('can:apresentar')->name('quadros.apresentacao');

    // Registro de software ("Acompanhar publicação") dos projetos concluídos: o vigente e os de cada semestre.
    Route::get('/registro', RegistroProjetos::class)->middleware('can:ver_registro')->name('registro');

    // Painel de dados (rascunho): números do sistema em gráficos, por ora só para a CITEC.
    Route::get('/painel-dados', PainelDados::class)->middleware('can:ver_painel_dados')->name('painel-dados');

    // Usuários e permissões: as contas são de verdade; os perfis ainda são a prévia.
    Route::get('/usuarios', UsuariosPermissoes::class)->middleware('can:gerenciar-usuarios')->name('usuarios');
    Route::get('/quadros/{quadro}/registro', RegistroProjetos::class)->middleware('can:ver_registro')->name('quadros.registro');

    // Endereço antigo da busca geral: hoje ela é o painel de busca sobre o quadro vigente.
    Route::get('/projetos', fn (Request $request) => to_route('raiz', array_filter([
        'painel' => 'busca', 'busca' => $request->string('q')->toString(), 'busca_status' => $request->string('status')->toString(),
    ], fn ($valor) => $valor !== '')))->name('projetos.index');
    // O projeto abre na janela do quadro do semestre dele (o endereço antigo da página própria continua valendo).
    Route::get('/projetos/{projeto}', fn (Projeto $projeto) => to_route('quadros.show', ['quadro' => $projeto->quadro_id, 'projeto' => $projeto->id]))
        ->name('projetos.show');

    Route::get('/anexos/{anexo}', [AnexoController::class, 'show'])->middleware('can:ver_projetos')->name('anexos.show');
    // Fotos do Hub de Aplicativos na janela do projeto (a API pública só as entrega com o projeto no Hub).
    Route::get('/fotos-hub/{foto}', [FotoHubController::class, 'show'])->middleware('can:fotos_hub')->name('fotos-hub.show');

    Route::get('/quadros/{quadro}/exportar/{formato}', [ExportacaoController::class, 'projetos'])
        ->whereIn('formato', ['csv', 'xlsx', 'pdf'])->middleware('can:exportar')->name('quadros.exportar');
    Route::get('/quadros/{quadro}/registro/exportar/{formato}', [ExportacaoController::class, 'registro'])
        ->whereIn('formato', ['csv', 'xlsx', 'pdf'])->middleware('can:exportar_registro')->name('quadros.registro.exportar');
    Route::get('/importacao/modelo.{formato}', [ExportacaoController::class, 'modelo'])
        ->whereIn('formato', ['csv', 'xlsx'])->middleware('can:importar')->name('importacao.modelo');
});
