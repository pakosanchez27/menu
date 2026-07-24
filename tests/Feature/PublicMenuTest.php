<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function crearProducto(string $nombre = 'Espresso', bool $disponible = true, bool $cafe = true): Producto
    {
        $g = Grupo::firstOrCreate(['slug' => 'cafe'], ['nombre' => 'Café', 'orden' => 0, 'visible' => true]);
        $c = Categoria::firstOrCreate(['grupo_id' => $g->id, 'nombre' => 'Expressos'], ['orden' => 0, 'visible' => true]);
        $p = Producto::create([
            'categoria_id' => $c->id, 'nombre' => $nombre,
            'disponible' => $disponible, 'contiene_cafe' => $cafe, 'orden' => 0,
        ]);
        Variante::create(['producto_id' => $p->id, 'etiqueta' => '', 'precio' => 33, 'orden' => 0]);

        return $p;
    }

    public function test_muestra_grupos_y_productos(): void
    {
        $this->crearProducto('Capuchino Especial');

        $this->get('/')
            ->assertOk()
            ->assertSee('Café')
            ->assertSee('Capuchino Especial')
            ->assertSee('$33');
    }

    public function test_solo_muestra_promociones_vigentes(): void
    {
        Promocion::create(['titulo' => 'Martes de bisquet', 'fija' => true, 'activa' => true, 'orden' => 0]);
        Promocion::create([
            'titulo' => 'Promo Vieja', 'fija' => false, 'activa' => true, 'orden' => 1,
            'inicia' => now()->subDays(40), 'termina' => now()->subDays(10),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Martes de bisquet')
            ->assertDontSee('Promo Vieja');
    }

    public function test_el_observer_invalida_el_cache_al_crear_producto(): void
    {
        $this->crearProducto('Existente');
        $this->get('/')->assertOk()->assertSee('Existente');   // cachea el menú

        // Un producto nuevo debe aparecer: el observer borró el caché al guardarlo.
        $this->crearProducto('Recien Creado');
        $this->get('/')->assertOk()->assertSee('Recien Creado');
    }

    public function test_aplica_los_colores_desde_ajustes(): void
    {
        $this->crearProducto();
        Ajuste::create(['clave' => 'color_acento', 'valor' => '#123456']);

        $this->get('/')->assertOk()->assertSee('#123456', false);
    }

    public function test_producto_agotado_se_muestra_con_badge(): void
    {
        $this->crearProducto('Agotadito', disponible: false);

        $this->get('/')->assertOk()->assertSee('Agotado');
    }
}
