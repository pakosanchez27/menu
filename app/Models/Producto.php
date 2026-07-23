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
}
