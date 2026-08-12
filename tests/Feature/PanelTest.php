<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Producto;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private function productoDePrueba(string $nombre = 'Espresso'): Producto
    {
        $grupo = Grupo::firstOrCreate(['slug' => 'cafe'], ['nombre' => 'Café', 'orden' => 0]);
        $cat = Categoria::firstOrCreate(
            ['grupo_id' => $grupo->id, 'nombre' => 'Expressos'],
            ['orden' => 0]
        );
        $prod = Producto::create([
            'categoria_id' => $cat->id, 'nombre' => $nombre, 'disponible' => true, 'orden' => 0,
        ]);
        Variante::create(['producto_id' => $prod->id, 'etiqueta' => '', 'precio' => 28, 'orden' => 0]);

        return $prod;
    }

    public function test_el_panel_exige_autenticacion(): void
    {
        $this->get('/panel')->assertRedirect('/login');
    }

    public function test_el_registro_publico_esta_desactivado(): void
    {
        $this->get('/register')->assertNotFound();
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('register'));
    }

    public function test_el_dueno_ve_el_panel_con_sus_productos(): void
    {
        $user = User::factory()->create();
        Ajuste::create(['clave' => 'nombre', 'valor' => 'Café Aurora']);
        $this->productoDePrueba('Capuchino Cremoso');

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('Café Aurora')          // marca del sidebar, no un nombre fijo
            ->assertSee('Capuchino Cremoso');   // producto inyectado en el JSON
    }

    public function test_el_panel_lleva_los_colores_del_negocio(): void
    {
        // El dueño trabaja aquí todos los días: el panel se ve como su marca,
        // igual que el menú, y de esos colores salen sus grises y sus bordes.
        $user = User::factory()->create();
        Ajuste::create(['clave' => 'color_acento', 'valor' => '#3E8FB0']);
        Ajuste::create(['clave' => 'color_principal', 'valor' => '#152331']);

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('--acento:#3E8FB0', false)
            ->assertSee('--marca:#152331', false)
            ->assertSee('--acento-txt:#161514', false);   // texto oscuro sobre ese azul
    }

    public function test_el_panel_no_trae_ninguna_marca_de_fabrica(): void
    {
        // Sin ajustes, el panel se presenta neutro: nada de la cafetería para la
        // que se hizo la primera versión debe quedar escrito en la plantilla.
        $user = User::factory()->create();

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('Tu cafetería')
            ->assertDontSee('La tierra del café');
    }

    public function test_el_panel_usa_el_logotipo_como_icono_de_pestana(): void
    {
        $user = User::factory()->create();
        Ajuste::create(['clave' => 'logo', 'valor' => 'uploads/marca/logo_prueba.webp']);

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('<link rel="icon" href="'.asset('uploads/marca/logo_prueba.webp').'"', false);
    }

    public function test_el_pie_de_la_barra_muestra_el_negocio_no_la_cuenta(): void
    {
        // El nombre del usuario es un dato interno y suele traer arrastrada la
        // marca de otro negocio: junto a «cerrar sesión» va el nombre real.
        $user = User::factory()->create(['name' => 'La tierra del café']);
        Ajuste::create(['clave' => 'nombre', 'valor' => 'Café Aurora']);

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('Café Aurora')
            ->assertDontSee('La tierra del café');
    }

    public function test_el_toggle_invierte_la_disponibilidad_y_responde_json(): void
    {
        $user = User::factory()->create();
        $prod = $this->productoDePrueba();

        $this->actingAs($user)
            ->patch("/panel/productos/{$prod->id}/disponibilidad", [], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['disponible' => false])
            ->assertJsonStructure(['disponible', 'mensaje']);

        $this->assertFalse($prod->fresh()->disponible);
    }

    public function test_borrado_de_producto(): void
    {
        $user = User::factory()->create();
        $prod = $this->productoDePrueba();

        $this->actingAs($user)
            ->delete("/panel/productos/{$prod->id}", [], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('productos', ['id' => $prod->id]);
        // La variante cayó por cascada.
        $this->assertDatabaseMissing('variantes', ['producto_id' => $prod->id]);
    }

    public function test_accion_masiva_marca_agotados(): void
    {
        $user = User::factory()->create();
        $a = $this->productoDePrueba('Uno');
        $b = $this->productoDePrueba('Dos');

        $this->actingAs($user)
            ->postJson('/panel/productos/masivo', [
                'accion' => 'agotado',
                'ids'    => [$a->id, $b->id],
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'total' => 2]);

        $this->assertFalse($a->fresh()->disponible);
        $this->assertFalse($b->fresh()->disponible);
    }

    public function test_accion_masiva_rechaza_accion_invalida(): void
    {
        $user = User::factory()->create();
        $prod = $this->productoDePrueba();

        $this->actingAs($user)
            ->postJson('/panel/productos/masivo', ['accion' => 'hackear', 'ids' => [$prod->id]])
            ->assertStatus(422);
    }

    public function test_edicion_devuelve_los_datos_completos(): void
    {
        $user = User::factory()->create();
        $prod = $this->productoDePrueba('Latte');

        $this->actingAs($user)
            ->getJson("/panel/productos/{$prod->id}/edicion")
            ->assertOk()
            ->assertJson([
                'id'           => $prod->id,
                'nombre'       => 'Latte',
                'categoria_id' => $prod->categoria_id,
            ])
            // 'grupos_opcion' en plural: un producto puede tener varios grupos
            // y el formulario los devuelve todos (ver VariantesYOpcionesTest).
            ->assertJsonStructure(['nombre', 'categoria_id', 'variantes', 'grupos_opcion']);
    }

    public function test_crear_producto_con_variantes_y_opciones(): void
    {
        $user = User::factory()->create();
        $grupo = Grupo::create(['nombre' => 'Café', 'slug' => 'cafe', 'orden' => 0]);
        $cat = Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Lattes', 'orden' => 0]);

        $payload = [
            'nombre' => 'Latte Nuevo', 'categoria_id' => $cat->id, 'ingredientes' => 'rico',
            'disponible' => true, 'contiene_cafe' => true, 'destacado' => false,
            'variantes' => [
                ['etiqueta' => 'Caliente', 'precio' => 50],
                ['etiqueta' => 'Frío', 'precio' => 60],
            ],
            'grupos_opcion' => [[
                'titulo' => 'Esencia', 'min' => 0, 'max' => 1,
                'opciones' => [['nombre' => 'Vainilla', 'precio_extra' => 0]],
            ]],
        ];

        $this->actingAs($user)
            ->postJson('/panel/productos', $payload)
            ->assertStatus(201)
            ->assertJson(['ok' => true]);

        $prod = Producto::where('nombre', 'Latte Nuevo')->first();
        $this->assertNotNull($prod);
        $this->assertTrue($prod->contiene_cafe);
        $this->assertCount(2, $prod->variantes);
        $this->assertCount(1, $prod->gruposOpcion);
        $this->assertEquals('Vainilla', $prod->gruposOpcion->first()->opciones->first()->nombre);
    }

    public function test_actualizar_reemplaza_variantes_y_quita_opciones(): void
    {
        $user = User::factory()->create();
        $prod = $this->productoDePrueba();
        // Le agregamos un grupo de opciones para verificar que se elimina al actualizar.
        $prod->gruposOpcion()->create(['titulo' => 'X', 'min' => 1, 'max' => 1])
            ->opciones()->create(['nombre' => 'A', 'precio_extra' => 0]);

        $payload = [
            'nombre' => 'Espresso Editado', 'categoria_id' => $prod->categoria_id,
            'disponible' => true, 'contiene_cafe' => false, 'destacado' => false,
            'variantes' => [['etiqueta' => '', 'precio' => 99]],
            'grupos_opcion' => [],
        ];

        $this->actingAs($user)
            ->putJson("/panel/productos/{$prod->id}", $payload)
            ->assertOk()
            ->assertJson(['ok' => true]);

        $prod->refresh();
        $this->assertEquals('Espresso Editado', $prod->nombre);
        $this->assertCount(1, $prod->variantes);
        $this->assertEquals('99.00', $prod->variantes->first()->precio);
        $this->assertCount(0, $prod->gruposOpcion);
    }

    public function test_crear_producto_sin_precio_falla(): void
    {
        $user = User::factory()->create();
        $grupo = Grupo::create(['nombre' => 'Café', 'slug' => 'cafe', 'orden' => 0]);
        $cat = Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Lattes', 'orden' => 0]);

        $this->actingAs($user)
            ->postJson('/panel/productos', [
                'nombre' => 'Sin precio', 'categoria_id' => $cat->id, 'variantes' => [],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('variantes');
    }

    public function test_subir_foto_genera_webp_y_miniatura(): void
    {
        $user = User::factory()->create();
        $prod = $this->productoDePrueba();
        $archivo = UploadedFile::fake()->image('cafe.jpg', 1200, 900);

        $this->actingAs($user)
            ->post("/panel/productos/{$prod->id}/foto", ['foto' => $archivo], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $prod->refresh();
        $this->assertStringEndsWith('.webp', (string) $prod->foto);
        $this->assertStringEndsWith('.webp', (string) $prod->foto_thumb);
        $this->assertFileExists(public_path($prod->foto));
        $this->assertFileExists(public_path($prod->foto_thumb));

        // limpieza de los archivos generados por la prueba
        @unlink(public_path($prod->foto));
        @unlink(public_path($prod->foto_thumb));
    }

    public function test_borrar_producto_elimina_sus_archivos(): void
    {
        $user = User::factory()->create();
        $prod = $this->productoDePrueba();
        $archivo = UploadedFile::fake()->image('x.png', 400, 400);

        $this->actingAs($user)
            ->post("/panel/productos/{$prod->id}/foto", ['foto' => $archivo], ['Accept' => 'application/json']);
        $prod->refresh();
        $foto = public_path($prod->foto);
        $thumb = public_path($prod->foto_thumb);
        $this->assertFileExists($foto);

        $this->actingAs($user)
            ->delete("/panel/productos/{$prod->id}", [], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertFileDoesNotExist($foto);
        $this->assertFileDoesNotExist($thumb);
    }

    public function test_subir_foto_rechaza_archivo_no_imagen(): void
    {
        $user = User::factory()->create();
        $prod = $this->productoDePrueba();
        $archivo = UploadedFile::fake()->create('doc.pdf', 200, 'application/pdf');

        $this->actingAs($user)
            ->post("/panel/productos/{$prod->id}/foto", ['foto' => $archivo], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('foto');
    }
}
