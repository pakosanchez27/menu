<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Horario extends Model
{
    protected $table = 'horarios';

    protected $fillable = ['dia', 'abre', 'cierra', 'cerrado'];

    protected $casts = [
        'dia'     => 'integer',
        'cerrado' => 'boolean',
    ];

    /** Nombres de los días, indexados por isoWeekday (1 = lunes). */
    public const DIAS = [
        1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves',
        5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
    ];

    public function nombreDia(): string
    {
        return self::DIAS[$this->dia] ?? '';
    }

    /**
     * ¿Cierra después de medianoche? (ej. abre 18:00 y cierra 02:00)
     */
    public function cruzaMedianoche(): bool
    {
        return ! $this->cerrado && $this->abre && $this->cierra && $this->cierra <= $this->abre;
    }

    /**
     * '8:00 — 22:00', o 'Cerrado'. Sin cero a la izquierda, como en un letrero.
     */
    public function rango(): string
    {
        if ($this->cerrado || ! $this->abre || ! $this->cierra) {
            return 'Cerrado';
        }

        return static::hora($this->abre).' — '.static::hora($this->cierra);
    }

    /** '08:00' -> '8:00' */
    public static function hora(?string $hhmm): string
    {
        return $hhmm ? ltrim($hhmm, '0') : '';
    }
}
