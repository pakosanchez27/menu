<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    protected $table = 'productos';

    protected $fillable = [
        'categoria_id', 'nombre', 'ingredientes', 'foto', 'foto_thumb',
        'contiene_cafe', 'disponible', 'destacado', 'orden',
    ];

    protected $casts = [
        'contiene_cafe' => 'boolean',
        'disponible'    => 'boolean',
        'destacado'     => 'boolean',
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function variantes(): HasMany
    {
        return $this->hasMany(Variante::class)->orderBy('orden');
    }

    public function gruposOpcion(): HasMany
    {
        return $this->hasMany(GrupoOpcion::class);
    }

    public function scopeDisponibles($q)
    {
        return $q->where('disponible', true);
    }

    public function scopeSinCafe($q)
    {
        return $q->where('contiene_cafe', false);
    }

    /**
     * Forma compacta que consume la tabla del panel (panel.js -> window.__PANEL.P).
     * Mismo shape del mockup: n, s, p|pv, c, out, destacado, ing, op.
     */
    public function paraPanel(): array
    {
        $this->loadMissing(['categoria', 'variantes', 'gruposOpcion.opciones']);

        $data = [
            'id'        => $this->id,
            // 'cat' es el id y 's' el nombre para mostrar: filtrar por nombre
            // se rompía en cuanto se renombraba o repetía una sección.
            'cat'       => $this->categoria_id,
            's'         => $this->categoria->nombre,
            'n'         => $this->nombre,
            'c'         => $this->contiene_cafe ? 1 : 0,
            'out'       => $this->disponible ? 0 : 1,
            'destacado' => $this->destacado ? 1 : 0,
        ];

        if ($this->ingredientes) {
            $data['ing'] = $this->ingredientes;
        }

        $vars = $this->variantes;
        if ($vars->count() === 1 && $vars->first()->etiqueta === '') {
            $data['p'] = (float) $vars->first()->precio;
        } else {
            $data['pv'] = $vars->map(fn ($v) => [$v->etiqueta, (float) $v->precio])->all();
        }

        $ops = $this->gruposOpcion->flatMap->opciones->pluck('nombre')->values()->all();
        if ($ops) {
            $data['op'] = $ops;
        }

        if ($this->foto_thumb) {
            $data['thumb'] = asset($this->foto_thumb);
        }

        return $data;
    }

    /**
     * Forma completa que consume el cajón de edición (todos los campos editables).
     */
    public function paraFormulario(): array
    {
        $this->loadMissing(['variantes', 'gruposOpcion.opciones']);

        return [
            'id'            => $this->id,
            'nombre'        => $this->nombre,
            'categoria_id'  => $this->categoria_id,
            'ingredientes'  => $this->ingredientes,
            'contiene_cafe' => (bool) $this->contiene_cafe,
            'disponible'    => (bool) $this->disponible,
            'destacado'     => (bool) $this->destacado,
            'foto'          => $this->foto ? asset($this->foto) : null,
            'thumb'         => $this->foto_thumb ? asset($this->foto_thumb) : null,
            'variantes'     => $this->variantes
                ->map(fn ($v) => ['etiqueta' => $v->etiqueta, 'precio' => (float) $v->precio])
                ->all(),
            // TODOS los grupos, no solo el primero: al guardar se reemplazan
            // por completo, así que devolver uno solo borraba los demás.
            'grupos_opcion' => $this->gruposOpcion->map(fn ($g) => [
                'titulo'   => $g->titulo,
                'min'      => (int) $g->min,
                'max'      => (int) $g->max,
                'opciones' => $g->opciones
                    ->map(fn ($o) => ['nombre' => $o->nombre, 'precio_extra' => (float) $o->precio_extra])
                    ->all(),
            ])->all(),
        ];
    }
}
