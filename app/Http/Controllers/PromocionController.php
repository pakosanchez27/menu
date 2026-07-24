<?php

namespace App\Http\Controllers;

use App\Models\Promocion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromocionController extends Controller
{
    /**
     * Datos de una promoción para el formulario de edición.
     */
    public function edicion(Promocion $promocion)
    {
        return response()->json($promocion->paraPanel());
    }

    /**
     * Enciende/apaga una promoción.
     */
    public function activa(Promocion $promocion)
    {
        $promocion->update(['activa' => ! $promocion->activa]);

        return response()->json([
            'activa'     => $promocion->activa,
            'promocion'  => $promocion->fresh()->paraPanel(),
            'mensaje'    => $promocion->activa
                ? "{$promocion->titulo} está activa"
                : "{$promocion->titulo} se desactivó",
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $datos['orden'] = (int) Promocion::max('orden') + 1;

        $promocion = Promocion::create($datos);

        return response()->json([
            'ok'         => true,
            'mensaje'    => "{$promocion->titulo} se creó",
            'promocion'  => $promocion->paraPanel(),
        ], 201);
    }

    public function update(Request $request, Promocion $promocion)
    {
        $promocion->update($this->validar($request));

        return response()->json([
            'ok'         => true,
            'mensaje'    => "{$promocion->titulo} se actualizó",
            'promocion'  => $promocion->fresh()->paraPanel(),
        ]);
    }

    public function destroy(Promocion $promocion)
    {
        $promocion->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Validación compartida. Las promos fijas no llevan fechas; las de
     * temporada las exigen.
     */
    private function validar(Request $request): array
    {
        $fija = $request->boolean('fija');

        $datos = $request->validate([
            'titulo'      => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'fija'        => ['boolean'],
            'activa'      => ['boolean'],
            'inicia'      => ['nullable', 'date', Rule::requiredIf(! $fija)],
            'termina'     => ['nullable', 'date', 'after_or_equal:inicia', Rule::requiredIf(! $fija)],
        ]);

        $datos['fija']   = $fija;
        $datos['activa'] = $request->boolean('activa');

        if ($fija) {
            $datos['inicia'] = null;
            $datos['termina'] = null;
        }

        return $datos;
    }
}
