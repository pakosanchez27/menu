<?php

use App\Http\Controllers\MenuController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MenuController::class, 'index'])->name('menu');

// El dashboard de Breeze redirige al panel del negocio.
Route::get('/dashboard', fn () => redirect()->route('panel.inicio'))
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->prefix('panel')->name('panel.')->group(function () {
    Route::get('/', [PanelController::class, 'index'])->name('inicio');

    Route::post('productos', [ProductoController::class, 'store'])->name('productos.store');
    Route::post('productos/{producto}/foto', [ProductoController::class, 'foto'])->name('productos.foto');
    Route::get('productos/{producto}/edicion', [ProductoController::class, 'edicion'])->name('productos.edicion');
    Route::put('productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
    Route::patch('productos/{producto}/disponibilidad', [ProductoController::class, 'disponibilidad'])
        ->name('productos.disp');
    Route::post('productos/masivo', [ProductoController::class, 'masivo'])->name('productos.masivo');
    Route::delete('productos/{producto}', [ProductoController::class, 'destroy'])->name('productos.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
