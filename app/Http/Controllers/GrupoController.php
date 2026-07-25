<?php

namespace App\Http\Controllers;

use App\Models\Grupo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GrupoController extends Controller
{
    /**
     * Crea un grupo (uno de los filtros grandes del menú: Café, Fríos…).
     *
     * El slug se genera del nombre porque es lo que va en el enlace del filtro
     * (#g-cafe). Si ya existe uno igual se le añade un número: el dueño no
     * tiene por qué saber qué es un slug.
     */
    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $grupo = Grupo::create([
            'nombre'    => $datos['nombre'],
            'subtitulo' => $datos['subtitulo'] ?? null,
            'slug'      => $this->slugLibre($datos['nombre']),
            'orden'     => self::siguienteOrden(Grupo::query()),
            'visible'   => true,
        ]);

        Cache::forget('menu_publico');

        return response()->json([
            'ok'      => true,
            'mensaje' => "{$grupo->nombre} se creó",
            'grupo'   => $grupo->paraPanel(),
        ], 201);
    }

    public function update(Request $request, Grupo $grupo)
    {
        $datos = $this->validar($request, $grupo);

        // El slug no se regenera al renombrar: los enlaces del menú que ya
        // circulan seguirían apuntando al anterior.
        $grupo->update([
            'nombre'    => $datos['nombre'],
            'subtitulo' => $datos['subtitulo'] ?? null,
        ]);

        Cache::forget('menu_publico');

        return response()->json([
            'ok'      => true,
            'mensaje' => "{$grupo->nombre} se actualizó",
            'grupo'   => $grupo->fresh()->paraPanel(),
        ]);
    }

    /**
     * Muestra u oculta el grupo entero (con todas sus secciones) del menú.
     */
    public function visibilidad(Grupo $grupo)
    {
        $grupo->update(['visible' => ! $grupo->visible]);
        Cache::forget('menu_publico');

        return response()->json([
            'visible' => $grupo->visible,
            'mensaje' => $grupo->visible
                ? "{$grupo->nombre} se muestra en el menú"
                : "{$grupo->nombre} se ocultó del menú",
        ]);
    }

    /**
     * Borra un grupo vacío. Si todavía tiene secciones se niega: borrarlo
     * arrastraría por cascada sus categorías y todos sus productos, y el dueño
     * no tiene forma de deshacerlo.
     */
    public function destroy(Grupo $grupo)
    {
        $secciones = $grupo->categorias()->count();

        if ($secciones > 0) {
            return response()->json([
                'ok'      => false,
                'mensaje' => "{$grupo->nombre} todavía tiene {$secciones} ".
                    ($secciones === 1 ? 'sección' : 'secciones').
                    '. Muévelas o bórralas antes de eliminar el grupo.',
            ], 422);
        }

        $nombre = $grupo->nombre;
        $grupo->delete();
        Cache::forget('menu_publico');

        return response()->json(['ok' => true, 'mensaje' => "{$nombre} se eliminó"]);
    }

    /**
     * Reordena los grupos según la lista de ids recibida.
     */
    public function reordenar(Request $request)
    {
        $datos = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:grupos,id'],
        ]);

        foreach ($datos['ids'] as $orden => $id) {
            Grupo::where('id', $id)->update(['orden' => $orden]);
        }

        Cache::forget('menu_publico');

        return response()->json(['ok' => true]);
    }

    private function validar(Request $request, ?Grupo $grupo = null): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:60',
                Rule::unique('grupos', 'nombre')->ignore($grupo?->id)],
            'subtitulo' => ['nullable', 'string', 'max:120'],
        ], [
            'nombre.unique' => 'Ya tienes un grupo con ese nombre.',
        ]);
    }

    /** Slug único a partir del nombre: 'Vinos y cervezas' -> 'vinos-y-cervezas'. */
    private function slugLibre(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'grupo';
        $slug = $base;
        $n = 2;

        while (Grupo::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$n}";
            $n++;
        }

        return $slug;
    }
}
