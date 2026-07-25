<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoriaController extends Controller
{
    /**
     * Crea una sección nueva dentro de un grupo (ej. "Vinos" dentro de Bebidas).
     */
    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $categoria = Categoria::create([
            'grupo_id' => $datos['grupo_id'],
            'nombre'   => $datos['nombre'],
            // Al final de su grupo, que es donde el dueño espera verla.
            'orden'    => self::siguienteOrden(Categoria::where('grupo_id', $datos['grupo_id'])),
            'visible'  => true,
        ]);

        Cache::forget('menu_publico');

        return response()->json([
            'ok'        => true,
            'mensaje'   => "{$categoria->nombre} se creó",
            'categoria' => $categoria->paraPanel(),
        ], 201);
    }

    /**
     * Renombra una sección o la cambia de grupo.
     */
    public function update(Request $request, Categoria $categoria)
    {
        $datos = $this->validar($request, $categoria);
        $cambiaDeGrupo = (int) $datos['grupo_id'] !== (int) $categoria->grupo_id;

        $categoria->update([
            'nombre'   => $datos['nombre'],
            'grupo_id' => $datos['grupo_id'],
            // Si se mudó de grupo, su orden anterior ya no significa nada.
            'orden'    => $cambiaDeGrupo
                ? self::siguienteOrden(Categoria::where('grupo_id', $datos['grupo_id']))
                : $categoria->orden,
        ]);

        Cache::forget('menu_publico');

        return response()->json([
            'ok'        => true,
            'mensaje'   => "{$categoria->nombre} se actualizó",
            'categoria' => $categoria->fresh()->paraPanel(),
        ]);
    }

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
     * Borra una sección vacía. Con productos dentro se niega: la cascada de la
     * base de datos se los llevaría junto con sus precios y fotos.
     */
    public function destroy(Categoria $categoria)
    {
        $productos = $categoria->productos()->count();

        if ($productos > 0) {
            return response()->json([
                'ok'      => false,
                'mensaje' => "{$categoria->nombre} todavía tiene {$productos} ".
                    ($productos === 1 ? 'producto' : 'productos').
                    '. Muévelos a otra sección o bórralos primero.',
            ], 422);
        }

        $nombre = $categoria->nombre;
        $categoria->delete();
        Cache::forget('menu_publico');

        return response()->json(['ok' => true, 'mensaje' => "{$nombre} se eliminó"]);
    }

    /**
     * Reordena las categorías.
     *
     * El orden se numera dentro de cada grupo: el menú público lista por grupo
     * y luego por orden, así que una numeración global hacía que arrastrar una
     * sección pareciera funcionar y se revirtiera al recargar.
     */
    public function reordenar(Request $request)
    {
        $datos = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:categorias,id'],
        ]);

        DB::transaction(function () use ($datos) {
            $categorias = Categoria::whereIn('id', $datos['ids'])->get()->keyBy('id');
            $porGrupo = [];

            foreach ($datos['ids'] as $id) {
                $categoria = $categorias->get($id);
                if (! $categoria) {
                    continue;
                }
                $grupo = $categoria->grupo_id;
                $porGrupo[$grupo] = ($porGrupo[$grupo] ?? -1) + 1;
                $categoria->update(['orden' => $porGrupo[$grupo]]);
            }
        });

        Cache::forget('menu_publico');

        return response()->json(['ok' => true]);
    }

    private function validar(Request $request, ?Categoria $categoria = null): array
    {
        return $request->validate([
            'nombre'   => ['required', 'string', 'max:80',
                // Puede repetirse el nombre entre grupos distintos, pero no dentro del mismo.
                Rule::unique('categorias', 'nombre')
                    ->where('grupo_id', $request->input('grupo_id'))
                    ->ignore($categoria?->id)],
            'grupo_id' => ['required', 'integer', 'exists:grupos,id'],
        ], [
            'nombre.unique' => 'Ese grupo ya tiene una sección con ese nombre.',
        ]);
    }
}
