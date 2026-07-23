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
        // Categorías ordenadas (para el filtro y el select del cajón).
        $categorias = Categoria::orderBy('grupo_id')->orderBy('orden')->get();
        $cats = $categorias->pluck('nombre')->values();

        // Productos en el formato que consume panel.js (mismo shape del mockup).
        $productos = Producto::with(['categoria', 'variantes', 'gruposOpcion.opciones'])
            ->orderBy('categoria_id')->orderBy('orden')->orderBy('id')
            ->get()
            ->map(function (Producto $p) {
                $data = [
                    'id'        => $p->id,
                    's'         => $p->categoria->nombre,
                    'n'         => $p->nombre,
                    'c'         => $p->contiene_cafe ? 1 : 0,
                    'out'       => $p->disponible ? 0 : 1,
                    'destacado' => $p->destacado ? 1 : 0,
                ];

                if ($p->ingredientes) {
                    $data['ing'] = $p->ingredientes;
                }

                // Precio único (una variante con etiqueta vacía) vs. varias variantes.
                $vars = $p->variantes;
                if ($vars->count() === 1 && $vars->first()->etiqueta === '') {
                    $data['p'] = $this->num($vars->first()->precio);
                } else {
                    $data['pv'] = $vars->map(fn ($v) => [$v->etiqueta, $this->num($v->precio)])->all();
                }

                $ops = $p->gruposOpcion->flatMap->opciones->pluck('nombre')->values()->all();
                if ($ops) {
                    $data['op'] = $ops;
                }

                return $data;
            })
            ->values();

        // Promociones con su estado calculado (activa / programada / vencida).
        $promos = Promocion::orderBy('orden')->get()->map(function (Promocion $pr) {
            return [
                'id'  => $pr->id,
                't'   => $pr->titulo,
                'd'   => $pr->descripcion ?? '',
                'ini' => $pr->fija ? 'Fija' : optional($pr->inicia)->format('d M') ?? '—',
                'fin' => $pr->fija ? 'Sin vencimiento' : optional($pr->termina)->format('d M') ?? '—',
                'est' => $this->estadoPromo($pr),
            ];
        })->values();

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

    private function num($valor): float
    {
        return (float) $valor;
    }

    private function estadoPromo(Promocion $pr): string
    {
        if (! $pr->activa) {
            return 'ven';
        }
        if ($pr->fija) {
            return 'act';
        }
        $hoy = now()->startOfDay();
        if ($pr->inicia && $pr->inicia->gt($hoy)) {
            return 'prog';
        }
        if ($pr->termina && $pr->termina->lt($hoy)) {
            return 'ven';
        }

        return 'act';
    }
}
