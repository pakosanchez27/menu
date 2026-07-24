<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Grupo;
use App\Models\Promocion;
use Illuminate\Support\Facades\Cache;

class MenuController extends Controller
{
    /**
     * Menú público (lo que ve el cliente al escanear el QR).
     */
    public function index()
    {
        // Estructura pesada del menú: cacheada para siempre, se invalida al
        // guardar cualquier producto/categoría/grupo/opción (ver InvalidaMenu).
        $grupos = Cache::rememberForever('menu_publico', function () {
            return Grupo::where('visible', true)->orderBy('orden')
                ->with(['categorias' => fn ($q) => $q->where('visible', true)->orderBy('orden')
                    ->with(['productos' => fn ($q) => $q->orderByDesc('destacado')->orderBy('orden')
                        ->with(['variantes', 'gruposOpcion.opciones'])])])
                ->get();
        });

        // Promociones FUERA del caché: dependen de la fecha (scopeVigentes usa
        // now()), así que rememberForever las congelaría. Son pocas y baratas.
        $promos = Promocion::vigentes()->orderBy('orden')->get();

        // Ajustes (colores, contacto…) frescos: es una sola consulta ligera.
        $ajustes = Ajuste::pluck('valor', 'clave');

        return view('menu', [
            'grupos'   => $grupos,
            'promos'   => $promos,
            'ajustes'  => $ajustes,
            'abierto'  => $this->estaAbierto(),
            'horarios' => [
                ['Lunes a viernes', '8:00 — 22:00'],
                ['Sábado', '9:00 — 23:00'],
                ['Domingo', '9:00 — 20:00'],
            ],
        ]);
    }

    /**
     * ¿Está abierto ahora según los horarios? (versión simple).
     */
    private function estaAbierto(): bool
    {
        $ahora = now();
        [$ini, $fin] = match (true) {
            $ahora->isoWeekday() <= 5 => ['08:00', '22:00'],
            $ahora->isoWeekday() === 6 => ['09:00', '23:00'],
            default => ['09:00', '20:00'],
        };
        $hm = $ahora->format('H:i');

        return $hm >= $ini && $hm <= $fin;
    }
}
