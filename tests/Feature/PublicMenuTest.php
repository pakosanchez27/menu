<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\Variante;
use App\Support\Tema;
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

    public function test_aplica_la_tipografia_la_forma_y_el_modo_de_color(): void
    {
        $this->crearProducto();
        Ajuste::create(['clave' => 'tipografia', 'valor' => 'urbana']);
        $this->crearAjuste('forma', 'redonda');
        $this->crearAjuste('tema', 'oscuro');

        $this->get('/')
            ->assertOk()
            ->assertSee('data-tema="oscuro"', false)
            ->assertSee('Space+Grotesk', false)      // la hoja de Google Fonts del preset
            ->assertSee("--f-titulo:'Space Grotesk'", false)
            ->assertSee('--r:26px', false);
    }

    public function test_ignora_una_identidad_visual_invalida(): void
    {
        // Un valor corrupto en la base no debe colarse dentro del <style> ni
        // dejar el menú sin colores: se cae al preset de fábrica.
        $this->crearProducto();
        $this->crearAjuste('color_acento', 'red;} body{display:none');
        $this->crearAjuste('tipografia', '../../etc/passwd');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('display:none', false)
            ->assertSee('--acento:'.Tema::COLORES['color_acento'], false);
    }

    public function test_el_filtro_sin_cafeina_solo_sale_si_hay_algo_con_cafe(): void
    {
        $this->crearProducto('Limonada', cafe: false);
        $this->get('/')->assertOk()->assertDontSee('Sin cafeína');

        $this->crearProducto('Espresso', cafe: true);
        $this->get('/')->assertOk()->assertSee('Sin cafeína');
    }

    public function test_sin_ajustes_no_queda_rastro_del_negocio_original(): void
    {
        // La plantilla es genérica: recién instalada no menciona la cafetería
        // para la que se hizo la primera versión.
        $this->crearProducto();

        $this->get('/')
            ->assertOk()
            ->assertSee('Tu cafetería')
            ->assertDontSee('La tierra del café')
            ->assertDontSee('latierradelcafe');
    }

    public function test_el_icono_de_la_pestana_es_el_logotipo(): void
    {
        $this->crearProducto();
        $this->crearAjuste('logo', 'uploads/marca/logo_prueba.webp');

        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="icon" href="'.asset('uploads/marca/logo_prueba.webp').'"', false)
            ->assertSee('rel="apple-touch-icon"', false);
    }

    public function test_sin_logotipo_el_icono_lleva_las_iniciales_del_negocio(): void
    {
        // Mejor las iniciales del negocio sobre su color de acento que el
        // icono de fábrica del framework en la pestaña del cliente.
        $this->crearProducto();
        $this->crearAjuste('nombre', 'Café Aurora');

        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="icon" href="data:image/svg+xml,', false)
            ->assertSee(rawurlencode('>CA</text>'), false);
    }

    private function crearAjuste(string $clave, string $valor): void
    {
        Ajuste::create(['clave' => $clave, 'valor' => $valor]);
    }
}
