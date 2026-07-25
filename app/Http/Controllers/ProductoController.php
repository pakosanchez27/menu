<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarProductoRequest;
use App\Models\Producto;
use App\Services\ProcesadorImagen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProductoController extends Controller
{
    /**
     * Datos completos de un producto para el cajón de edición.
     */
    public function edicion(Producto $producto)
    {
        return response()->json($producto->paraFormulario());
    }

    /**
     * Sube y procesa la foto de un producto (WebP + miniatura).
     * Reemplaza la foto anterior si la había.
     */
    public function foto(Request $request, Producto $producto, ProcesadorImagen $procesador)
    {
        $datos = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.ProcesadorImagen::maximoKb()],
        ] + ProcesadorImagen::reglasRecorte());

        // Borra la foto vieja para no dejar huérfanos en public/uploads.
        $procesador->borrar($producto->foto, $producto->foto_thumb);

        $rutas = $procesador->guardar($request->file('foto'), 'productos', $datos['recorte'] ?? null);
        $producto->update(['foto' => $rutas['foto'], 'foto_thumb' => $rutas['thumb']]);
        Cache::forget('menu_publico');

        return response()->json([
            'ok'       => true,
            'mensaje'  => "Foto de {$producto->nombre} actualizada",
            'producto' => $producto->fresh()->paraPanel(),
        ]);
    }

    /**
     * Crea un producto nuevo con sus variantes y grupos de opciones.
     */
    public function store(GuardarProductoRequest $request)
    {
        $producto = DB::transaction(function () use ($request) {
            $orden = (int) Producto::where('categoria_id', $request->categoria_id)->max('orden');
            $producto = new Producto(['orden' => $orden + 1]);
            $this->guardar($producto, $request);

            return $producto;
        });

        Cache::forget('menu_publico');

        return response()->json([
            'ok'       => true,
            'mensaje'  => "{$producto->nombre} se creó",
            'producto' => $producto->fresh()->paraPanel(),
        ], 201);
    }

    /**
     * Actualiza un producto existente (reemplaza sus variantes y opciones).
     */
    public function update(GuardarProductoRequest $request, Producto $producto)
    {
        DB::transaction(fn () => $this->guardar($producto, $request));

        Cache::forget('menu_publico');

        return response()->json([
            'ok'       => true,
            'mensaje'  => "{$producto->nombre} se actualizó",
            'producto' => $producto->fresh()->paraPanel(),
        ]);
    }

    /**
     * Lógica compartida de guardado. Reemplaza variantes y grupos de opciones
     * por completo (es más simple y seguro que hacer diff; son pocos registros).
     */
    private function guardar(Producto $producto, GuardarProductoRequest $request): void
    {
        $producto->fill([
            'categoria_id'  => $request->categoria_id,
            'nombre'        => $request->nombre,
            'ingredientes'  => $request->ingredientes,
            'contiene_cafe' => $request->boolean('contiene_cafe'),
            'disponible'    => $request->boolean('disponible'),
            'destacado'     => $request->boolean('destacado'),
        ])->save();

        // Variantes
        $producto->variantes()->delete();
        foreach ($request->variantes as $i => $v) {
            $producto->variantes()->create([
                'etiqueta' => $v['etiqueta'] ?? '',
                'precio'   => $v['precio'],
                'orden'    => $i,
            ]);
        }

        // Grupos de opciones (las opciones caen por cascada al borrar el grupo).
        $producto->gruposOpcion()->delete();
        foreach ($request->grupos_opcion ?? [] as $g) {
            $grupo = $producto->gruposOpcion()->create([
                'titulo' => $g['titulo'],
                'min'    => $g['min'],
                'max'    => $g['max'],
            ]);
            foreach ($g['opciones'] as $o) {
                $grupo->opciones()->create([
                    'nombre'       => $o['nombre'],
                    'precio_extra' => $o['precio_extra'],
                ]);
            }
        }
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

    /**
     * Borra un producto (las variantes y opciones caen por cascada en la BD).
     * También borra sus archivos de imagen.
     */
    public function destroy(Producto $producto, ProcesadorImagen $procesador)
    {
        $procesador->borrar($producto->foto, $producto->foto_thumb);
        $producto->delete();
        Cache::forget('menu_publico');

        return response()->json(['ok' => true]);
    }

    /**
     * Acciones masivas sobre varios productos a la vez.
     */
    public function masivo(Request $request, ProcesadorImagen $procesador)
    {
        $datos = $request->validate([
            'accion' => 'required|in:disponible,agotado,eliminar',
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer|exists:productos,id',
        ]);

        $query = Producto::whereIn('id', $datos['ids']);

        if ($datos['accion'] === 'eliminar') {
            // Borra los archivos de imagen antes de eliminar los registros.
            foreach ($query->get(['foto', 'foto_thumb']) as $p) {
                $procesador->borrar($p->foto, $p->foto_thumb);
            }
        }

        $total = match ($datos['accion']) {
            'disponible' => $query->update(['disponible' => true]),
            'agotado'    => $query->update(['disponible' => false]),
            'eliminar'   => $query->delete(),
        };

        Cache::forget('menu_publico');

        return response()->json(['ok' => true, 'total' => $total]);
    }
}
