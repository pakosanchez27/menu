<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Producto;
use App\Models\Promocion;
use App\Services\Agenda;
use App\Services\ProcesadorImagen;

class PanelController extends Controller
{
    public function index(Agenda $agenda)
    {
        // Grupos (los filtros grandes) y sus secciones, para la vista Categorías.
        $grupos = Grupo::orderBy('orden')->get()->map->paraPanel()->values();

        $categorias = Categoria::orderBy('grupo_id')->orderBy('orden')->get();
        $cats = $categorias->map->paraPanel()->values();

        // Productos en el formato que consume panel.js (mismo shape del mockup).
        $productos = Producto::with(['categoria', 'variantes', 'gruposOpcion.opciones'])
            ->orderBy('categoria_id')->orderBy('orden')->orderBy('id')
            ->get()
            ->map(fn (Producto $p) => $p->paraPanel())
            ->values();

        // Promociones con su estado calculado (activa / programada / vencida).
        $promos = Promocion::orderBy('orden')->get()->map->paraPanel()->values();

        $ajustes = Ajuste::pluck('valor', 'clave');

        // Horario semanal (7 filas editables) y días especiales.
        $dias = $agenda->horarios()->map(fn ($h) => [
            'dia'     => $h->dia,
            'nombre'  => $h->nombreDia(),
            'abre'    => $h->abre ?? '09:00',
            'cierra'  => $h->cierra ?? '18:00',
            'cerrado' => (bool) $h->cerrado,
        ])->values();

        $especiales = $agenda->especiales()
            ->sortBy(fn ($d) => $d->fecha->timestamp)
            ->map->paraPanel()
            ->values();

        return view('panel.index', [
            'grupos'        => $grupos,
            'cats'          => $cats,
            'productos'     => $productos,
            'promos'        => $promos,
            'ajustes'       => $ajustes,
            'dias'          => $dias,
            'especiales'    => $especiales,
            'resumenDias'   => $agenda->paraMenu(),
            'maxSubidaKb'   => ProcesadorImagen::maximoKb(),
            'cntCategorias' => $categorias->count(),
            'cntPromos'     => $promos->count(),
        ]);
    }
}
