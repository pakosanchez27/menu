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
        $this->productoDePrueba('Capuchino Cremoso');

        $this->actingAs($user)->get('/panel')
            ->assertOk()
            ->assertSee('La tierra del café')   // marca del sidebar
            ->assertSee('Capuchino Cremoso');   // producto inyectado en el JSON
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
}
