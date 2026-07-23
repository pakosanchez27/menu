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
}
