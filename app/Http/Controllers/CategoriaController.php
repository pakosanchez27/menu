<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CategoriaController extends Controller
{
    /**
     * Muestra u oculta una categoría en el menú público.
     */
    public function visibilidad(Categoria $categoria)
    {
        $categoria->update(['visible' => ! $categoria->visible]);
        Cache::forget('menu_publico');

        return response()->json([
            'visible' => $categoria->visible,
            'mensaje' => $categoria->visible
                ? "{$categoria->nombre} se muestra en el menú"
                : "{$categoria->nombre} se ocultó del menú",
        ]);
    }

    /**
     * Reordena las categorías según el arreglo de ids recibido.
     */
    public function reordenar(Request $request)
    {
        $datos = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:categorias,id'],
        ]);

        foreach ($datos['ids'] as $orden => $id) {
            Categoria::where('id', $id)->update(['orden' => $orden]);
        }

        Cache::forget('menu_publico');

        return response()->json(['ok' => true]);
    }
}
