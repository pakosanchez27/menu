<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Services\ProcesadorImagen;
use Illuminate\Http\Request;

class AjusteController extends Controller
{
    /**
     * Sube y procesa el logotipo del negocio (WebP). Reemplaza el anterior.
     */
    public function logo(Request $request, ProcesadorImagen $procesador)
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $anterior = Ajuste::where('clave', 'logo')->value('valor');
        $procesador->borrar($anterior);

        $ruta = $procesador->guardarLogo($request->file('logo'));
        Ajuste::updateOrCreate(['clave' => 'logo'], ['valor' => $ruta]);

        return response()->json([
            'ok'      => true,
            'mensaje' => 'Logo actualizado',
            'url'     => asset($ruta),
        ]);
    }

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
