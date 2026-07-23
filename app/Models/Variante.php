<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Variante extends Model
{
    protected $table = 'variantes';

    // La tabla no tiene columnas created_at/updated_at.
    public $timestamps = false;

    protected $fillable = [
        'producto_id', 'etiqueta', 'precio', 'disponible', 'orden',
    ];

    protected $casts = [
        'precio'     => 'decimal:2',
        'disponible' => 'boolean',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
