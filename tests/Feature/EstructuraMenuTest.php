<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Producto;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Alta, renombrado y borrado de los grupos y secciones del menú.
 * Antes solo se podían reordenar y ocultar: crear una sección nueva
 * obligaba a tocar la base de datos a mano.
 */
class EstructuraMenuTest extends TestCase
{
    use RefreshDatabase;

    private function login(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function grupo(string $nombre = 'Café', string $slug = 'cafe'): Grupo
    {
        return Grupo::create(['nombre' => $nombre, 'slug' => $slug, 'orden' => 0, 'visible' => true]);
    }

    /* ---------------- grupos ---------------- */

    public function test_crear_un_grupo_le_genera_su_enlace(): void
    {
        $this->login();

        $this->postJson('/panel/grupos', ['nombre' => 'Vinos y cervezas'])
            ->assertStatus(201)
            ->assertJsonPath('grupo.nombre', 'Vinos y cervezas')
            ->assertJsonPath('grupo.slug', 'vinos-y-cervezas')
            ->assertJsonPath('grupo.visible', true);

        $this->assertDatabaseHas('grupos', ['slug' => 'vinos-y-cervezas']);
    }

    public function test_dos_grupos_parecidos_no_chocan_de_enlace(): void
    {
        $this->login();
        $this->grupo('Postres', 'postres');

        // Mismo slug de partida, distinto nombre: se numera solo.
        $this->postJson('/panel/grupos', ['nombre' => 'Postres!'])
            ->assertStatus(201)
            ->assertJsonPath('grupo.slug', 'postres-2');
    }

    public function test_no_se_repiten_los_nombres_de_grupo(): void
    {
        $this->login();
        $this->grupo('Café', 'cafe');

        $this->postJson('/panel/grupos', ['nombre' => 'Café'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nombre');
    }

    public function test_renombrar_un_grupo_no_le_cambia_el_enlace(): void
    {
        $this->login();
        $grupo = $this->grupo('Fríos', 'frios');

        $this->putJson("/panel/grupos/{$grupo->id}", [
            'nombre' => 'Bebidas frías', 'subtitulo' => 'Para el calor',
        ])->assertOk()->assertJsonPath('grupo.nombre', 'Bebidas frías');

        $grupo->refresh();
        $this->assertSame('Bebidas frías', $grupo->nombre);
        $this->assertSame('Para el calor', $grupo->subtitulo);
        // El slug se queda: los enlaces que ya circulan deben seguir sirviendo.
        $this->assertSame('frios', $grupo->slug);
    }

    public function test_ocultar_un_grupo_lo_saca_del_menu(): void
    {
        $this->login();
        $grupo = $this->grupo();
        $cat = Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Lattes', 'orden' => 0]);
        $prod = Producto::create(['categoria_id' => $cat->id, 'nombre' => 'Latte Taro', 'orden' => 0]);
        Variante::create(['producto_id' => $prod->id, 'etiqueta' => '', 'precio' => 60, 'orden' => 0]);

        $this->get('/')->assertSee('Latte Taro');

        $this->patchJson("/panel/grupos/{$grupo->id}/visibilidad")
            ->assertOk()
            ->assertJsonPath('visible', false);

        $this->get('/')->assertDontSee('Latte Taro');
    }

    public function test_no_deja_borrar_un_grupo_con_secciones(): void
    {
        $this->login();
        $grupo = $this->grupo();
        Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Lattes', 'orden' => 0]);

        $this->deleteJson("/panel/grupos/{$grupo->id}")
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        // El borrado en cascada se habría llevado la sección y sus productos.
        $this->assertDatabaseHas('grupos', ['id' => $grupo->id]);
        $this->assertSame(1, Categoria::count());
    }

    public function test_borra_un_grupo_vacio(): void
    {
        $this->login();
        $grupo = $this->grupo('Temporal', 'temporal');

        $this->deleteJson("/panel/grupos/{$grupo->id}")->assertOk();
        $this->assertSame(0, Grupo::where('id', $grupo->id)->count());
    }

    /* ---------------- secciones ---------------- */

    public function test_crear_una_seccion_dentro_de_un_grupo(): void
    {
        $this->login();
        $grupo = $this->grupo('Otras bebidas', 'bebidas');

        $this->postJson('/panel/categorias', ['nombre' => 'Vinos', 'grupo_id' => $grupo->id])
            ->assertStatus(201)
            ->assertJsonPath('categoria.nombre', 'Vinos')
            ->assertJsonPath('categoria.grupo_id', $grupo->id);

        $this->assertDatabaseHas('categorias', ['nombre' => 'Vinos', 'grupo_id' => $grupo->id]);
    }

    public function test_la_seccion_nueva_va_al_final_de_su_grupo(): void
    {
        $this->login();
        $grupo = $this->grupo();
        Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Primera', 'orden' => 0]);
        Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Segunda', 'orden' => 1]);

        $this->postJson('/panel/categorias', ['nombre' => 'Tercera', 'grupo_id' => $grupo->id])
            ->assertStatus(201)
            ->assertJsonPath('categoria.orden', 2);
    }

    public function test_el_nombre_de_seccion_se_puede_repetir_entre_grupos(): void
    {
        $this->login();
        $cafe = $this->grupo('Café', 'cafe');
        $frios = $this->grupo('Fríos', 'frios');

        $this->postJson('/panel/categorias', ['nombre' => 'Clásicos', 'grupo_id' => $cafe->id])
            ->assertStatus(201);
        // Mismo nombre, otro grupo: permitido, es lo normal en una carta.
        $this->postJson('/panel/categorias', ['nombre' => 'Clásicos', 'grupo_id' => $frios->id])
            ->assertStatus(201);
        // Repetirlo dentro del mismo grupo, no.
        $this->postJson('/panel/categorias', ['nombre' => 'Clásicos', 'grupo_id' => $cafe->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nombre');
    }

    public function test_renombrar_una_seccion_se_ve_en_el_menu(): void
    {
        $this->login();
        $grupo = $this->grupo();
        $cat = Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Lattes', 'orden' => 0]);
        $prod = Producto::create(['categoria_id' => $cat->id, 'nombre' => 'Latte', 'orden' => 0]);
        Variante::create(['producto_id' => $prod->id, 'etiqueta' => '', 'precio' => 60, 'orden' => 0]);

        $this->putJson("/panel/categorias/{$cat->id}", [
            'nombre' => 'Lattes 16 oz', 'grupo_id' => $grupo->id,
        ])->assertOk();

        $this->get('/')->assertSee('Lattes 16 oz')->assertDontSee('>Lattes<', false);
    }

    public function test_mover_una_seccion_de_grupo(): void
    {
        $this->login();
        $cafe = $this->grupo('Café', 'cafe');
        $frios = $this->grupo('Fríos', 'frios');
        $cat = Categoria::create(['grupo_id' => $cafe->id, 'nombre' => 'Frappés', 'orden' => 3]);

        $this->putJson("/panel/categorias/{$cat->id}", [
            'nombre' => 'Frappés', 'grupo_id' => $frios->id,
        ])->assertOk();

        $cat->refresh();
        $this->assertSame($frios->id, $cat->grupo_id);
        // Su orden viejo no significaba nada en el grupo nuevo.
        $this->assertSame(0, $cat->orden);
    }

    public function test_no_deja_borrar_una_seccion_con_productos(): void
    {
        $this->login();
        $grupo = $this->grupo();
        $cat = Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Lattes', 'orden' => 0]);
        Producto::create(['categoria_id' => $cat->id, 'nombre' => 'Latte', 'orden' => 0]);

        $this->deleteJson("/panel/categorias/{$cat->id}")
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        $this->assertSame(1, Producto::count());
    }

    public function test_borra_una_seccion_vacia(): void
    {
        $this->login();
        $grupo = $this->grupo();
        $cat = Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Sobra', 'orden' => 0]);

        $this->deleteJson("/panel/categorias/{$cat->id}")->assertOk();
        $this->assertSame(0, Categoria::count());
    }

    /* ---------------- orden ---------------- */

    public function test_el_orden_se_numera_dentro_de_cada_grupo(): void
    {
        $this->login();
        $cafe = $this->grupo('Café', 'cafe');
        $frios = $this->grupo('Fríos', 'frios');

        $a = Categoria::create(['grupo_id' => $cafe->id, 'nombre' => 'A', 'orden' => 0]);
        $b = Categoria::create(['grupo_id' => $cafe->id, 'nombre' => 'B', 'orden' => 1]);
        $c = Categoria::create(['grupo_id' => $frios->id, 'nombre' => 'C', 'orden' => 0]);
        $d = Categoria::create(['grupo_id' => $frios->id, 'nombre' => 'D', 'orden' => 1]);

        // Llega la lista completa en el orden en que se ve en pantalla.
        $this->postJson('/panel/categorias/orden', [
            'ids' => [$b->id, $a->id, $d->id, $c->id],
        ])->assertOk();

        // Cada grupo se numera desde cero: una numeración global hacía que el
        // orden se revirtiera al recargar el panel.
        $this->assertSame(0, $b->fresh()->orden);
        $this->assertSame(1, $a->fresh()->orden);
        $this->assertSame(0, $d->fresh()->orden);
        $this->assertSame(1, $c->fresh()->orden);
    }

    public function test_reordenar_grupos(): void
    {
        $this->login();
        $uno = $this->grupo('Uno', 'uno');
        $dos = $this->grupo('Dos', 'dos');

        $this->postJson('/panel/grupos/orden', ['ids' => [$dos->id, $uno->id]])->assertOk();

        $this->assertSame(0, $dos->fresh()->orden);
        $this->assertSame(1, $uno->fresh()->orden);
    }

    public function test_todo_exige_autenticacion(): void
    {
        $grupo = $this->grupo();

        $this->postJson('/panel/grupos', ['nombre' => 'X'])->assertUnauthorized();
        $this->putJson("/panel/grupos/{$grupo->id}", ['nombre' => 'X'])->assertUnauthorized();
        $this->deleteJson("/panel/grupos/{$grupo->id}")->assertUnauthorized();
        $this->postJson('/panel/categorias', ['nombre' => 'X'])->assertUnauthorized();
    }
}
