<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\GrupoOpcion;
use App\Models\Opcion;
use App\Models\Producto;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Presentaciones con cualquier etiqueta y varios grupos de opciones por
 * producto. Antes el panel solo entendía tres formatos de precio fijos y un
 * único grupo de opciones, y editar un producto con dos grupos borraba el
 * segundo sin avisar.
 */
class VariantesYOpcionesTest extends TestCase
{
    use RefreshDatabase;

    private function login(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function categoria(): Categoria
    {
        $grupo = Grupo::create(['nombre' => 'Salados', 'slug' => 'salados', 'orden' => 0]);

        return Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Paninis', 'orden' => 0]);
    }

    /** Producto con dos grupos de opciones, que es lo que antes se perdía. */
    private function productoConDosGrupos(Categoria $cat): Producto
    {
        $prod = Producto::create(['categoria_id' => $cat->id, 'nombre' => 'Panini', 'orden' => 0]);
        Variante::create(['producto_id' => $prod->id, 'etiqueta' => '', 'precio' => 95, 'orden' => 0]);

        $proteina = GrupoOpcion::create([
            'producto_id' => $prod->id, 'titulo' => 'Elige tu proteína', 'min' => 1, 'max' => 1,
        ]);
        Opcion::create(['grupo_opcion_id' => $proteina->id, 'nombre' => 'Pollo', 'precio_extra' => 0]);
        Opcion::create(['grupo_opcion_id' => $proteina->id, 'nombre' => 'Arrachera', 'precio_extra' => 25]);

        $aderezo = GrupoOpcion::create([
            'producto_id' => $prod->id, 'titulo' => 'Elige tus aderezos', 'min' => 0, 'max' => 2,
        ]);
        Opcion::create(['grupo_opcion_id' => $aderezo->id, 'nombre' => 'Chipotle', 'precio_extra' => 0]);
        Opcion::create(['grupo_opcion_id' => $aderezo->id, 'nombre' => 'Mostaza', 'precio_extra' => 0]);

        return $prod;
    }

    /* ---------------- presentaciones libres ---------------- */

    public function test_admite_etiquetas_de_presentacion_cualesquiera(): void
    {
        $this->login();
        $cat = $this->categoria();

        $this->postJson('/panel/productos', [
            'nombre' => 'Limonada', 'categoria_id' => $cat->id,
            'variantes' => [
                ['etiqueta' => 'Chico', 'precio' => 45],
                ['etiqueta' => 'Mediano', 'precio' => 60],
                ['etiqueta' => 'Grande', 'precio' => 75],
            ],
        ])->assertStatus(201);

        $prod = Producto::where('nombre', 'Limonada')->firstOrFail();
        $this->assertSame(
            [['Chico', 45.0], ['Mediano', 60.0], ['Grande', 75.0]],
            $prod->variantes->map(fn ($v) => [$v->etiqueta, (float) $v->precio])->all()
        );
    }

    public function test_una_presentacion_sin_etiqueta_es_precio_unico(): void
    {
        $this->login();
        $cat = $this->categoria();

        $this->postJson('/panel/productos', [
            'nombre' => 'Expresso', 'categoria_id' => $cat->id,
            'variantes' => [['etiqueta' => '', 'precio' => 33]],
        ])->assertStatus(201)->assertJsonPath('producto.p', 33);
    }

    public function test_el_menu_publico_muestra_todas_las_presentaciones(): void
    {
        $this->login();
        $cat = $this->categoria();

        $this->postJson('/panel/productos', [
            'nombre' => 'Michelada', 'categoria_id' => $cat->id,
            'variantes' => [
                ['etiqueta' => 'Media', 'precio' => 70],
                ['etiqueta' => 'Litro', 'precio' => 120],
            ],
        ])->assertStatus(201);

        $this->get('/')->assertOk()->assertSee('Media')->assertSee('Litro')->assertSee('120');
    }

    public function test_editar_conserva_las_presentaciones_con_etiquetas_libres(): void
    {
        $this->login();
        $cat = $this->categoria();
        $prod = Producto::create(['categoria_id' => $cat->id, 'nombre' => 'Jugo', 'orden' => 0]);
        Variante::create(['producto_id' => $prod->id, 'etiqueta' => 'Chico', 'precio' => 40, 'orden' => 0]);
        Variante::create(['producto_id' => $prod->id, 'etiqueta' => 'Grande', 'precio' => 65, 'orden' => 1]);

        // El formulario devuelve tal cual lo guardado, sin encajarlo a la fuerza
        // en Caliente/Frío como hacía antes.
        $this->getJson("/panel/productos/{$prod->id}/edicion")
            ->assertOk()
            ->assertJsonPath('variantes.0.etiqueta', 'Chico')
            ->assertJsonPath('variantes.1.etiqueta', 'Grande');
    }

    /* ---------------- varios grupos de opciones ---------------- */

    public function test_el_formulario_devuelve_todos_los_grupos_de_opciones(): void
    {
        $this->login();
        $prod = $this->productoConDosGrupos($this->categoria());

        $respuesta = $this->getJson("/panel/productos/{$prod->id}/edicion")->assertOk();

        // Antes solo llegaba el primero, así que al guardar se perdía el resto.
        $respuesta->assertJsonCount(2, 'grupos_opcion')
            ->assertJsonPath('grupos_opcion.0.titulo', 'Elige tu proteína')
            ->assertJsonPath('grupos_opcion.1.titulo', 'Elige tus aderezos')
            ->assertJsonPath('grupos_opcion.1.max', 2);
    }

    public function test_guardar_un_producto_con_dos_grupos_los_conserva(): void
    {
        $this->login();
        $prod = $this->productoConDosGrupos($this->categoria());

        // Se manda de vuelta lo mismo que entrega el formulario.
        $forma = $this->getJson("/panel/productos/{$prod->id}/edicion")->json();

        $this->putJson("/panel/productos/{$prod->id}", [
            'nombre'        => $forma['nombre'],
            'categoria_id'  => $forma['categoria_id'],
            'variantes'     => $forma['variantes'],
            'grupos_opcion' => $forma['grupos_opcion'],
        ])->assertOk();

        $prod->refresh();
        $this->assertCount(2, $prod->gruposOpcion);
        $this->assertSame('Elige tus aderezos', $prod->gruposOpcion[1]->titulo);
        $this->assertSame(4, Opcion::count());
    }

    public function test_el_precio_extra_de_cada_opcion_se_guarda(): void
    {
        $this->login();
        $cat = $this->categoria();

        $this->postJson('/panel/productos', [
            'nombre' => 'Bagel', 'categoria_id' => $cat->id,
            'variantes' => [['etiqueta' => '', 'precio' => 80]],
            'grupos_opcion' => [[
                'titulo' => 'Extras', 'min' => 0, 'max' => 3,
                'opciones' => [
                    ['nombre' => 'Tocino', 'precio_extra' => 20],
                    ['nombre' => 'Aguacate', 'precio_extra' => 15],
                    ['nombre' => 'Queso', 'precio_extra' => 0],
                ],
            ]],
        ])->assertStatus(201);

        $prod = Producto::where('nombre', 'Bagel')->firstOrFail();
        $opciones = $prod->gruposOpcion->first()->opciones;

        // El panel fijaba el extra en 0 y se perdía el cobro.
        $this->assertSame(20.0, (float) $opciones[0]->precio_extra);
        $this->assertSame(15.0, (float) $opciones[1]->precio_extra);
        $this->assertSame(0.0, (float) $opciones[2]->precio_extra);
    }

    public function test_el_menu_publico_lista_los_dos_grupos(): void
    {
        $this->login();
        $this->productoConDosGrupos($this->categoria());

        $this->get('/')
            ->assertOk()
            ->assertSee('Elige tu proteína')
            ->assertSee('Elige tus aderezos')
            ->assertSee('Arrachera')
            ->assertSee('Chipotle');
    }

    public function test_el_pedido_lleva_los_dos_grupos_con_su_precio_extra(): void
    {
        $this->login();
        $this->productoConDosGrupos($this->categoria());
        \App\Models\Ajuste::updateOrCreate(['clave' => 'whatsapp'], ['valor' => '55 1234 5678']);

        $html = $this->get('/')->assertOk()->getContent();

        // El botón + del menú tiene que llevar los dos grupos para que el
        // cliente pueda elegir proteína Y aderezo.
        $this->assertStringContainsString('Elige tu proteína', $html);
        $this->assertStringContainsString('Elige tus aderezos', $html);
        $this->assertStringContainsString('Arrachera', $html);
        $this->assertStringContainsString('25', $html);
    }

    public function test_rechaza_un_maximo_menor_que_el_minimo(): void
    {
        $this->login();
        $cat = $this->categoria();

        $this->postJson('/panel/productos', [
            'nombre' => 'Raro', 'categoria_id' => $cat->id,
            'variantes' => [['etiqueta' => '', 'precio' => 10]],
            'grupos_opcion' => [[
                'titulo' => 'Imposible', 'min' => 3, 'max' => 1,
                'opciones' => [['nombre' => 'A', 'precio_extra' => 0]],
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors('grupos_opcion.0.max');
    }

    public function test_quitar_todos_los_grupos_deja_el_producto_limpio(): void
    {
        $this->login();
        $prod = $this->productoConDosGrupos($this->categoria());

        $this->putJson("/panel/productos/{$prod->id}", [
            'nombre' => 'Panini', 'categoria_id' => $prod->categoria_id,
            'variantes' => [['etiqueta' => '', 'precio' => 95]],
            'grupos_opcion' => [],
        ])->assertOk();

        $this->assertCount(0, $prod->fresh()->gruposOpcion);
        // Las opciones caen por cascada al borrar sus grupos.
        $this->assertSame(0, Opcion::count());
    }
}
