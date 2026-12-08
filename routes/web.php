<?php

use App\Http\Controllers\ClienteController;
use App\Http\Controllers\KitController;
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
});

require __DIR__.'/settings.php';
