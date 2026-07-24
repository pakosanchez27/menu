<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuardarProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La ruta ya está protegida por el middleware 'auth'.
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre'        => ['required', 'string', 'max:255'],
            'categoria_id'  => ['required', 'integer', 'exists:categorias,id'],
            'ingredientes'  => ['nullable', 'string', 'max:1000'],
            'contiene_cafe' => ['boolean'],
            'disponible'    => ['boolean'],
            'destacado'     => ['boolean'],

            // Al menos una variante. Precio único = una variante con etiqueta vacía.
            'variantes'             => ['required', 'array', 'min:1'],
            'variantes.*.etiqueta'  => ['nullable', 'string', 'max:255'],
            'variantes.*.precio'    => ['required', 'numeric', 'min:0', 'max:99999.99'],

            // Grupos de opciones (opcional).
            'grupos_opcion'                       => ['nullable', 'array'],
            'grupos_opcion.*.titulo'              => ['required', 'string', 'max:255'],
            'grupos_opcion.*.min'                 => ['required', 'integer', 'min:0', 'max:20'],
            'grupos_opcion.*.max'                 => ['required', 'integer', 'min:1', 'max:20', 'gte:grupos_opcion.*.min'],
            'grupos_opcion.*.opciones'            => ['required', 'array', 'min:1'],
            'grupos_opcion.*.opciones.*.nombre'   => ['required', 'string', 'max:255'],
            'grupos_opcion.*.opciones.*.precio_extra' => ['required', 'numeric', 'min:0', 'max:99999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'variantes.required' => 'El producto necesita al menos un precio.',
            'variantes.*.precio.required' => 'Cada variante necesita un precio.',
            'grupos_opcion.*.max.gte' => 'El máximo de opciones no puede ser menor que el mínimo.',
        ];
    }
}
