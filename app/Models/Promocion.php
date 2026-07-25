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

    /**
     * Estado para el panel: act (vigente) | prog (programada) | ven (vencida/inactiva).
     */
    public function estado(): string
    {
        if (! $this->activa) {
            return 'ven';
        }
        if ($this->fija) {
            return 'act';
        }
        $hoy = now()->startOfDay();
        if ($this->inicia && $this->inicia->gt($hoy)) {
            return 'prog';
        }
        if ($this->termina && $this->termina->lt($hoy)) {
            return 'ven';
        }

        return 'act';
    }

    /**
     * Forma que consume el panel (tarjetas + formulario de edición).
     */
    public function paraPanel(): array
    {
        return [
            'id'      => $this->id,
            't'       => $this->titulo,
            'd'       => $this->descripcion ?? '',
            'img'     => $this->imagen ? asset($this->imagen) : null,
            'fija'    => (bool) $this->fija,
            'activa'  => (bool) $this->activa,
            'inicia'  => optional($this->inicia)->format('Y-m-d'),
            'termina' => optional($this->termina)->format('Y-m-d'),
            'ini'     => $this->fija ? 'Fija' : (optional($this->inicia)->format('d/m/Y') ?? '—'),
            'fin'     => $this->fija ? 'Sin vencimiento' : (optional($this->termina)->format('d/m/Y') ?? '—'),
            'est'     => $this->estado(),
        ];
    }
}
