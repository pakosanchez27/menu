<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Promocion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PanelEscrituraTest extends TestCase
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
        $g = Grupo::create(['nombre' => 'Café', 'slug' => 'cafe', 'orden' => 0]);

        return Categoria::create(['grupo_id' => $g->id, 'nombre' => 'Lattes', 'orden' => 0, 'visible' => true]);
    }

    public function test_guardar_ajustes(): void
    {
        $this->login();

        $this->putJson('/panel/ajustes', [
            'nombre' => 'Mi Café', 'color_acento' => '#123456', 'whatsapp' => '5215500000000',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('ajustes', ['clave' => 'nombre', 'valor' => 'Mi Café']);
        $this->assertDatabaseHas('ajustes', ['clave' => 'color_acento', 'valor' => '#123456']);
    }

    public function test_guardar_identidad_visual(): void
    {
        $this->login();

        $this->putJson('/panel/ajustes', [
            'tema' => 'oscuro', 'tipografia' => 'natural', 'forma' => 'recta',
            'nota_pie' => 'Precios en pesos.',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('ajustes', ['clave' => 'tema', 'valor' => 'oscuro']);
        $this->assertDatabaseHas('ajustes', ['clave' => 'tipografia', 'valor' => 'natural']);
        $this->assertDatabaseHas('ajustes', ['clave' => 'forma', 'valor' => 'recta']);
    }

    public function test_rechaza_una_identidad_visual_fuera_de_catalogo(): void
    {
        // Los colores acaban dentro de un <style> del menú público y los presets
        // se traducen a nombres de fuentes: solo entran valores conocidos.
        $this->login();

        $this->putJson('/panel/ajustes', ['color_acento' => 'red;} body{display:none'])
            ->assertStatus(422)->assertJsonValidationErrors('color_acento');

        $this->putJson('/panel/ajustes', ['tipografia' => 'comic'])
            ->assertStatus(422)->assertJsonValidationErrors('tipografia');

        $this->putJson('/panel/ajustes', ['tema' => 'neon'])
            ->assertStatus(422)->assertJsonValidationErrors('tema');
    }

    public function test_toggle_visibilidad_de_categoria(): void
    {
        $this->login();
        $cat = $this->categoria();

        $this->patchJson("/panel/categorias/{$cat->id}/visibilidad")
            ->assertOk()->assertJson(['visible' => false]);

        $this->assertFalse($cat->fresh()->visible);
    }

    public function test_reordenar_categorias(): void
    {
        $this->login();
        $g = Grupo::create(['nombre' => 'Café', 'slug' => 'cafe', 'orden' => 0]);
        $a = Categoria::create(['grupo_id' => $g->id, 'nombre' => 'A', 'orden' => 0]);
        $b = Categoria::create(['grupo_id' => $g->id, 'nombre' => 'B', 'orden' => 1]);

        $this->postJson('/panel/categorias/orden', ['ids' => [$b->id, $a->id]])
            ->assertOk()->assertJson(['ok' => true]);

        $this->assertEquals(0, $b->fresh()->orden);
        $this->assertEquals(1, $a->fresh()->orden);
    }

    public function test_toggle_activa_de_promocion(): void
    {
        $this->login();
        $promo = Promocion::create(['titulo' => 'X', 'fija' => true, 'activa' => true, 'orden' => 0]);

        $this->patchJson("/panel/promociones/{$promo->id}/activa")
            ->assertOk()->assertJson(['activa' => false]);

        $this->assertFalse($promo->fresh()->activa);
    }

    public function test_crear_promocion_de_temporada(): void
    {
        $this->login();

        $this->postJson('/panel/promociones', [
            'titulo' => 'Rosca', 'descripcion' => 'de reyes', 'fija' => false, 'activa' => true,
            'inicia' => '2027-01-01', 'termina' => '2027-01-15',
        ])->assertStatus(201)->assertJson(['ok' => true]);

        $this->assertDatabaseHas('promociones', ['titulo' => 'Rosca', 'fija' => false]);
    }

    public function test_promocion_de_temporada_exige_fechas(): void
    {
        $this->login();

        $this->postJson('/panel/promociones', ['titulo' => 'Sin fechas', 'fija' => false, 'activa' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['inicia', 'termina']);
    }

    public function test_promocion_fija_ignora_fechas(): void
    {
        $this->login();

        $this->postJson('/panel/promociones', ['titulo' => 'Martes', 'fija' => true, 'activa' => true])
            ->assertStatus(201);

        $this->assertDatabaseHas('promociones', ['titulo' => 'Martes', 'fija' => true, 'inicia' => null]);
    }

    public function test_actualizar_y_borrar_promocion(): void
    {
        $this->login();
        $promo = Promocion::create(['titulo' => 'Vieja', 'fija' => true, 'activa' => true, 'orden' => 0]);

        $this->putJson("/panel/promociones/{$promo->id}", ['titulo' => 'Nueva', 'fija' => true, 'activa' => false])
            ->assertOk();
        $this->assertEquals('Nueva', $promo->fresh()->titulo);

        $this->deleteJson("/panel/promociones/{$promo->id}")->assertOk();
        $this->assertDatabaseMissing('promociones', ['id' => $promo->id]);
    }

    public function test_subir_logo(): void
    {
        $this->login();
        $archivo = UploadedFile::fake()->image('logo.png', 500, 500);

        $this->post('/panel/ajustes/logo', ['logo' => $archivo], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $ruta = Ajuste::where('clave', 'logo')->value('valor');
        $this->assertNotNull($ruta);
        $this->assertStringEndsWith('.webp', $ruta);
        $this->assertFileExists(public_path($ruta));

        @unlink(public_path($ruta));  // limpieza
    }

    public function test_qr_genera_svg(): void
    {
        $this->login();

        $res = $this->get('/panel/qr')->assertOk();
        $this->assertStringContainsString('image/svg+xml', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $res->getContent());
    }

    public function test_login_muestra_el_nombre_del_negocio(): void
    {
        Ajuste::create(['clave' => 'nombre', 'valor' => 'Mi Café de Prueba']);

        $this->get('/login')->assertOk()->assertSee('Mi Café de Prueba');
    }
}
