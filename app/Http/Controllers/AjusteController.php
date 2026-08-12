<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Services\ProcesadorImagen;
use App\Support\Tema;
use App\Support\Whatsapp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AjusteController extends Controller
{
    /**
     * Sube y procesa el logotipo del negocio (WebP). Reemplaza el anterior.
     */
    public function logo(Request $request, ProcesadorImagen $procesador)
    {
        $datos = $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.ProcesadorImagen::maximoKb()],
        ] + ProcesadorImagen::reglasRecorte());

        $anterior = Ajuste::where('clave', 'logo')->value('valor');
        $procesador->borrar($anterior);

        $ruta = $procesador->guardarLogo($request->file('logo'), 'marca', $datos['recorte'] ?? null);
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
        // Los colores acaban dentro de un <style> del menú público: se exige
        // hexadecimal para que nadie pueda colar reglas CSS por ahí.
        $hex = ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/'];

        $datos = $request->validate([
            'nombre'          => ['nullable', 'string', 'max:255'],
            'frase'           => ['nullable', 'string', 'max:255'],
            'direccion'       => ['nullable', 'string', 'max:1000'],
            'maps'            => ['nullable', 'string', 'max:500'],
            'whatsapp'        => ['nullable', 'string', 'max:50', 'regex:/^[\d\s()+.-]*$/'],
            'wa_lada'         => ['nullable', 'string', 'max:4', 'regex:/^\+?\d*$/'],
            'wa_msg'          => ['nullable', 'string', 'max:500'],
            'social'          => ['nullable', 'string', 'max:255'],
            'nota_pie'        => ['nullable', 'string', 'max:600'],
            'color_principal' => $hex,
            'color_acento'    => $hex,
            'color_ingr'      => $hex,
            'color_fondo'     => $hex,
            // Presets de la plantilla: solo valores conocidos (ver App\Support\Tema).
            'tema'            => ['nullable', Rule::in(array_keys(Tema::TEMAS))],
            'tipografia'      => ['nullable', Rule::in(array_keys(Tema::FUENTES))],
            'forma'           => ['nullable', Rule::in(array_keys(Tema::FORMAS))],
        ]);

        foreach ($datos as $clave => $valor) {
            Ajuste::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        }

        // Se devuelve el enlace ya armado para que el panel avise si el número
        // no sirve, en vez de que el dueño lo descubra por un cliente perdido.
        $wa = Whatsapp::numero($datos['whatsapp'] ?? null, $datos['wa_lada'] ?? null);

        return response()->json([
            'ok'      => true,
            'mensaje' => 'Información guardada',
            'wa'      => [
                'valido' => Whatsapp::valido($datos['whatsapp'] ?? null, $datos['wa_lada'] ?? null),
                'numero' => $wa,
                'enlace' => $wa ? 'https://wa.me/'.$wa : null,
            ],
        ]);
    }
}
