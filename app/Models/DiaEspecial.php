<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiaEspecial extends Model
{
    protected $table = 'dias_especiales';

    protected $fillable = ['fecha', 'motivo', 'cerrado', 'abre', 'cierra'];

    protected $casts = [
        'fecha'   => 'date',
        'cerrado' => 'boolean',
    ];

    /** De hoy en adelante, en orden. Lo pasado no se le muestra al cliente. */
    public function scopeProximos($q)
    {
        return $q->whereDate('fecha', '>=', now()->toDateString())->orderBy('fecha');
    }

    public function rango(): string
    {
        if ($this->cerrado || ! $this->abre || ! $this->cierra) {
            return 'Cerrado';
        }

        return Horario::hora($this->abre).' — '.Horario::hora($this->cierra);
    }

    /** '25 de diciembre' */
    public function fechaLarga(): string
    {
        return $this->fecha->locale('es')->isoFormat('D [de] MMMM');
    }

    public function paraPanel(): array
    {
        return [
            'id'      => $this->id,
            'fecha'   => $this->fecha->format('Y-m-d'),
            'larga'   => $this->fechaLarga(),
            'motivo'  => $this->motivo,
            'cerrado' => $this->cerrado,
            'abre'    => $this->abre,
            'cierra'  => $this->cierra,
            'rango'   => $this->rango(),
            'pasado'  => $this->fecha->lt(now()->startOfDay()),
        ];
    }
}
