<?php

namespace App\Http\Controllers;

use App\Models\Grupo;
use App\Models\Producto;
use Illuminate\Support\Facades\Cache;

class ProductoController extends Controller
{
    /**
     * Tabla de productos del panel, agrupada por grupo y categoría.
     */
    public function index()
    {
        $grupos = Grupo::orderBy('orden')
            ->with(['categorias' => fn ($q) => $q->orderBy('orden')
                ->with(['productos' => fn ($q) => $q->orderBy('orden')
                    ->with('variantes')])])
            ->get();

        return view('panel.productos.index', compact('grupos'));
    }

    /**
     * Toggle de disponibilidad — el endpoint más usado del panel.
     * Devuelve JSON; el rollback ante fallo de red vive en el cliente (Alpine).
     */
    public function disponibilidad(Producto $producto)
    {
        $producto->update(['disponible' => ! $producto->disponible]);
        Cache::forget('menu_publico');

        return response()->json([
            'disponible' => $producto->disponible,
            'mensaje'    => $producto->disponible
                ? "{$producto->nombre} vuelve a estar disponible"
                : "{$producto->nombre} se marcó como agotado",
        ]);
    }
}
