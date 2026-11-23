<?php

use App\Http\Controllers\AplicativoController;
use Illuminate\Support\Facades\Route;

// API pública, só de leitura, para o site do Hub de Aplicativos (sem login). Os erros saem em JSON
// (bootstrap/app.php).

// Id só com dígitos e cabendo num bigint: o resto é 404, não um erro do banco.
$id = '[0-9]{1,18}';

Route::prefix('aplicativos')->name('api.aplicativos.')->group(function () use ($id) {
    Route::middleware('throttle:60,1')->group(function () use ($id) {
        Route::get('/', [AplicativoController::class, 'index'])->name('index');
        Route::get('/filtros', [AplicativoController::class, 'filtros'])->name('filtros');
        Route::get('/{aplicativo}', [AplicativoController::class, 'show'])->where('aplicativo', $id)->name('show');
    });
    // As imagens têm limite próprio, mais folgado: uma página do Hub sozinha pede 24 logos.
    Route::get('/fotos/{foto}', [AplicativoController::class, 'foto'])->where('foto', $id)->middleware('throttle:600,1')->name('foto');
});
