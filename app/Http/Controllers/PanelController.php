<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Producto;
use App\Models\Promocion;

class PanelController extends Controller
{
    public function index()
    {
        $stats = [
            'grupos'      => Grupo::count(),
            'categorias'  => Categoria::count(),
            'productos'   => Producto::count(),
            'agotados'    => Producto::where('disponible', false)->count(),
            'destacados'  => Producto::where('destacado', true)->count(),
            'promos'      => Promocion::vigentes()->count(),
        ];

        return view('panel.inicio', compact('stats'));
    }
}
