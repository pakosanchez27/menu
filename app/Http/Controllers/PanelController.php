<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Promocion;

class PanelController extends Controller
{
    public function index()
    {
        // Categorías ordenadas: {id, nombre, visible} para filtro, select y la vista Categorías.
        $categorias = Categoria::orderBy('grupo_id')->orderBy('orden')->get();
        $cats = $categorias->map(fn (Categoria $c) => [
            'id' => $c->id, 'nombre' => $c->nombre, 'visible' => (bool) $c->visible,
        ])->values();

        // Productos en el formato que consume panel.js (mismo shape del mockup).
        $productos = Producto::with(['categoria', 'variantes', 'gruposOpcion.opciones'])
            ->orderBy('categoria_id')->orderBy('orden')->orderBy('id')
            ->get()
            ->map(fn (Producto $p) => $p->paraPanel())
            ->values();

        // Promociones con su estado calculado (activa / programada / vencida).
        $promos = Promocion::orderBy('orden')->get()->map->paraPanel()->values();

        $ajustes = Ajuste::pluck('valor', 'clave');

        $dias = [
            ['Lunes a viernes', '08:00', '22:00'],
            ['Sábado', '09:00', '23:00'],
            ['Domingo', '09:00', '20:00'],
        ];

        return view('panel.index', [
            'cats'          => $cats,
            'productos'     => $productos,
            'promos'        => $promos,
            'ajustes'       => $ajustes,
            'dias'          => $dias,
            'cntCategorias' => $categorias->count(),
            'cntPromos'     => $promos->count(),
        ]);
    }
}
