<?php

use App\Http\Controllers\AjusteController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromocionController;
use App\Http\Controllers\QrController;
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

    // Categorías
    Route::patch('categorias/{categoria}/visibilidad', [CategoriaController::class, 'visibilidad'])
        ->name('categorias.visibilidad');
    Route::post('categorias/orden', [CategoriaController::class, 'reordenar'])->name('categorias.orden');

    // Promociones
    Route::post('promociones', [PromocionController::class, 'store'])->name('promociones.store');
    Route::get('promociones/{promocion}/edicion', [PromocionController::class, 'edicion'])->name('promociones.edicion');
    Route::put('promociones/{promocion}', [PromocionController::class, 'update'])->name('promociones.update');
    Route::patch('promociones/{promocion}/activa', [PromocionController::class, 'activa'])->name('promociones.activa');
    Route::delete('promociones/{promocion}', [PromocionController::class, 'destroy'])->name('promociones.destroy');

    // Información (ajustes)
    Route::put('ajustes', [AjusteController::class, 'update'])->name('ajustes.update');
    Route::post('ajustes/logo', [AjusteController::class, 'logo'])->name('ajustes.logo');

    // Código QR del menú (SVG, apunta al dominio raíz)
    Route::get('qr', QrController::class)->name('qr');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
