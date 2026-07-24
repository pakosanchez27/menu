<?php

namespace App\Providers;

use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\GrupoOpcion;
use App\Models\Opcion;
use App\Models\Producto;
use App\Models\Variante;
use App\Observers\InvalidaMenu;
use Illuminate\Support\ServiceProvider;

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
        // Invalida el caché del menú público al cambiar cualquier pieza del menú.
        // Incluye Opcion y GrupoOpcion (que el roadmap original olvidaba).
        foreach ([Producto::class, Variante::class, Categoria::class, Grupo::class,
            GrupoOpcion::class, Opcion::class] as $modelo) {
            $modelo::observe(InvalidaMenu::class);
        }
    }
}
