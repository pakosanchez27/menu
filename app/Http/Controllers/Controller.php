<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Siguiente posición libre en una lista ordenada.
     *
     * Sobre una lista vacía devuelve 0, no 1: max('orden') es null y sumarle
     * uno dejaba un hueco al principio.
     */
    protected static function siguienteOrden(\Illuminate\Database\Eloquent\Builder $consulta): int
    {
        $ultimo = $consulta->max('orden');

        return $ultimo === null ? 0 : (int) $ultimo + 1;
    }
}
