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

    /**
     * Forma que consume la vista Categorías del panel.
     *
     * Ojo con la columna 'visible': Eloquent ya tiene una propiedad $visible
     * (la lista blanca de serialización). Dentro del modelo, $this->visible
     * devolvería ESA propiedad —un array vacío— en vez del dato. Por eso se
     * lee con getAttribute(). Desde fuera del modelo no pasa, porque ahí sí
     * entra __get().
     */
    public function paraPanel(): array
    {
        return [
            'id'        => $this->id,
            'nombre'    => $this->nombre,
            'subtitulo' => $this->subtitulo ?? '',
            'slug'      => $this->slug,
            'visible'   => (bool) $this->getAttribute('visible'),
            'orden'     => (int) $this->orden,
        ];
    }
}
