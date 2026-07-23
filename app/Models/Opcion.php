<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Opcion extends Model
{
    protected $table = 'opciones';

    // La tabla no tiene columnas created_at/updated_at.
    public $timestamps = false;

    protected $fillable = [
        'grupo_opcion_id', 'nombre', 'precio_extra', 'disponible',
    ];

    protected $casts = [
        'precio_extra' => 'decimal:2',
        'disponible'   => 'boolean',
    ];

    public function grupoOpcion(): BelongsTo
    {
        return $this->belongsTo(GrupoOpcion::class, 'grupo_opcion_id');
    }
}
