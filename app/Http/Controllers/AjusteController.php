<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use Illuminate\Http\Request;

class AjusteController extends Controller
{
    /**
     * Guarda los datos del negocio (Información). Los ajustes se leen frescos
     * en el menú público, así que los cambios (colores, WhatsApp…) se ven al
     * instante sin tocar el caché.
     */
    public function update(Request $request)
    {
        $datos = $request->validate([
            'nombre'          => ['nullable', 'string', 'max:255'],
            'frase'           => ['nullable', 'string', 'max:255'],
            'direccion'       => ['nullable', 'string', 'max:1000'],
            'maps'            => ['nullable', 'string', 'max:500'],
            'whatsapp'        => ['nullable', 'string', 'max:50'],
            'wa_msg'          => ['nullable', 'string', 'max:500'],
            'social'          => ['nullable', 'string', 'max:255'],
            'color_principal' => ['nullable', 'string', 'max:9'],
            'color_acento'    => ['nullable', 'string', 'max:9'],
            'color_ingr'      => ['nullable', 'string', 'max:9'],
            'color_fondo'     => ['nullable', 'string', 'max:9'],
        ]);

        foreach ($datos as $clave => $valor) {
            Ajuste::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        }

        return response()->json(['ok' => true, 'mensaje' => 'Información guardada']);
    }
}
