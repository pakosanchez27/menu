<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrupoOpcion extends Model
{
    protected $table = 'grupos_opcion';

    // La tabla no tiene columnas created_at/updated_at.
    public $timestamps = false;

    protected $fillable = [
        'producto_id', 'titulo', 'min', 'max',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(Opcion::class, 'grupo_opcion_id');
    }
}
