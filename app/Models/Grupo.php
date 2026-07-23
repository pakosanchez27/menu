<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grupo extends Model
{
    protected $table = 'grupos';

    protected $fillable = [
        'nombre', 'slug', 'subtitulo', 'orden', 'visible',
    ];

    protected $casts = [
        'visible' => 'boolean',
    ];

    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class)->orderBy('orden');
    }

    public function scopeVisibles($q)
    {
        return $q->where('visible', true);
    }
}
