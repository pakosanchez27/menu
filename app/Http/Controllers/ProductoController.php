<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProductoController extends Controller
{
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

    /**
     * Borra un producto (las variantes y opciones caen por cascada en la BD).
     */
    public function destroy(Producto $producto)
    {
        $producto->delete();
        Cache::forget('menu_publico');

        return response()->json(['ok' => true]);
    }

    /**
     * Acciones masivas sobre varios productos a la vez.
     */
    public function masivo(Request $request)
    {
        $datos = $request->validate([
            'accion' => 'required|in:disponible,agotado,eliminar',
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer|exists:productos,id',
        ]);

        $query = Producto::whereIn('id', $datos['ids']);

        $total = match ($datos['accion']) {
            'disponible' => $query->update(['disponible' => true]),
            'agotado'    => $query->update(['disponible' => false]),
            'eliminar'   => $query->delete(),
        };

        Cache::forget('menu_publico');

        return response()->json(['ok' => true, 'total' => $total]);
    }
}
