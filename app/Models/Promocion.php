<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promocion extends Model
{
    protected $table = 'promociones';

    protected $fillable = [
        'titulo', 'descripcion', 'imagen', 'fija',
        'inicia', 'termina', 'activa', 'orden',
    ];

    protected $casts = [
        'fija'    => 'boolean',
        'activa'  => 'boolean',
        'inicia'  => 'date',
        'termina' => 'date',
    ];

    /**
     * Promociones vigentes: activas y (fijas o dentro del rango de fechas).
     * Se filtra por fecha al leer, sin cron. Ver roadmap Fase 3.
     */
    public function scopeVigentes($q)
    {
        return $q->where('activa', true)->where(function ($q) {
            $q->where('fija', true)
              ->orWhere(function ($q) {
                  $q->whereDate('inicia', '<=', now())
                    ->whereDate('termina', '>=', now());
              });
        });
    }
}
