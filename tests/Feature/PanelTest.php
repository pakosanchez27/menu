<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Producto;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private function productoDePrueba(): Producto
    {
        $grupo = Grupo::create(['nombre' => 'Café', 'slug' => 'cafe', 'orden' => 0]);
        $cat = Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Expressos', 'orden' => 0]);
        $prod = Producto::create(['categoria_id' => $cat->id, 'nombre' => 'Espresso', 'disponible' => true, 'orden' => 0]);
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

    public function test_el_dueno_ve_el_panel_y_los_productos(): void
    {
        $user = User::factory()->create();
        $this->productoDePrueba();

        $this->actingAs($user)->get('/panel')->assertOk()->assertSee('Panel');
        $this->actingAs($user)->get('/panel/productos')->assertOk()->assertSee('Espresso');
    }

    public function test_el_toggle_invierte_la_disponibilidad_y_responde_json(): void
    {
        $user = User::factory()->create();
        $prod = $this->productoDePrueba();
        $this->assertTrue($prod->disponible);

        $res = $this->actingAs($user)
            ->patch("/panel/productos/{$prod->id}/disponibilidad", [], ['Accept' => 'application/json']);

        $res->assertOk()
            ->assertJson(['disponible' => false])
            ->assertJsonStructure(['disponible', 'mensaje']);

        $this->assertFalse($prod->fresh()->disponible);

        // Segundo toggle: vuelve a disponible
        $this->actingAs($user)
            ->patch("/panel/productos/{$prod->id}/disponibilidad", [], ['Accept' => 'application/json'])
            ->assertJson(['disponible' => true]);

        $this->assertTrue($prod->fresh()->disponible);
    }
}
