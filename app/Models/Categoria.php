<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $fillable = [
        'grupo_id', 'nombre', 'orden', 'visible',
    ];

    protected $casts = [
        'visible' => 'boolean',
    ];

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupo::class);
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class)->orderBy('orden');
    }

    public function scopeVisibles($q)
    {
        return $q->where('visible', true);
    }

    /**
     * Forma que consume la vista Categorías del panel.
     *
     * 'visible' se lee con getAttribute porque Eloquent ya usa la propiedad
     * $visible para la serialización: dentro del modelo, $this->visible
     * devolvería un array vacío en lugar del dato (ver Grupo::paraPanel).
     */
    public function paraPanel(): array
    {
        return [
            'id'       => $this->id,
            'nombre'   => $this->nombre,
            'grupo_id' => $this->grupo_id,
            'visible'  => (bool) $this->getAttribute('visible'),
            'orden'    => (int) $this->orden,
        ];
    }
}
