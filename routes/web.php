<?php

use App\Http\Controllers\ClienteController;
use App\Http\Controllers\KitController;
use App\Http\Controllers\NotaEntradaController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\SkuBuscaController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::get('manifest.webmanifest', PwaManifestController::class)->name('pwa.manifest');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::resource('clientes', ClienteController::class)->except('show');
    Route::resource('produtos', ProdutoController::class)->except('show');
    Route::resource('kits', KitController::class)->except('show');
    Route::get('skus/busca', SkuBuscaController::class)->name('skus.busca');

    Route::get('notas-entrada', [NotaEntradaController::class, 'index'])->name('notas-entrada.index');
    Route::post('notas-entrada/sincronizar', [NotaEntradaController::class, 'sincronizar'])
        ->middleware('throttle:6,1')
        ->name('notas-entrada.sincronizar');
    Route::post('notas-entrada/importar', [NotaEntradaController::class, 'importar'])
        ->middleware('throttle:20,1')
        ->name('notas-entrada.importar');
    Route::get('notas-entrada/{nota}/conferir', [NotaEntradaController::class, 'conferir'])->name('notas-entrada.conferir');
    Route::post('notas-entrada/{nota}/receber', [NotaEntradaController::class, 'receber'])->name('notas-entrada.receber');
    Route::patch('notas-entrada/{nota}/ignorar', [NotaEntradaController::class, 'ignorar'])->name('notas-entrada.ignorar');
    Route::patch('notas-entrada/{nota}/restaurar', [NotaEntradaController::class, 'restaurar'])->name('notas-entrada.restaurar');
});

require __DIR__.'/settings.php';
