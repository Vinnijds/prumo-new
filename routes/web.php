<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use App\Support\Portal;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Raiz
|--------------------------------------------------------------------------
| Local, porta 8000 (painel) → login do painel
| Porta 8001 (app) e online  → site institucional da empresa
*/
Route::get('/', function () {
    return Portal::isAdmin(request()) ? redirect()->route('login') : app(PublicSiteController::class)->home();
})->name('site.home');

/*
|--------------------------------------------------------------------------
| Painel administrativo (porta 8000 / caminhos do painel)
|--------------------------------------------------------------------------
*/
Route::middleware(['port:admin', 'auth', 'admin'])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // Perfil do administrador (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Manifesto PWA dinâmico (nome, cor e ícone da empresa)
Route::get('/manifest.webmanifest', \App\Http\Controllers\WebManifestController::class)->name('manifest');

// Logotipos e fotos guardados no banco (online)
Route::get('/arquivos/{path}', [\App\Http\Controllers\StoredFileController::class, 'show'])
    ->where('path', '.*')->name('stored-file');

require __DIR__.'/auth.php';
