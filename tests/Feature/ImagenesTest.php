<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\User;
use App\Services\ProcesadorImagen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImagenesTest extends TestCase
{
    use RefreshDatabase;

    /** Archivos creados durante el test, para limpiarlos al terminar. */
    private array $creados = [];

    protected function tearDown(): void
    {
        foreach ($this->creados as $ruta) {
            if (is_file(public_path($ruta))) {
                @unlink(public_path($ruta));
            }
        }

        parent::tearDown();
    }

    private function login(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function producto(): Producto
    {
        $grupo = Grupo::create(['nombre' => 'Café', 'slug' => 'cafe', 'orden' => 0]);
        $cat = Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Lattes', 'orden' => 0]);

        return Producto::create(['categoria_id' => $cat->id, 'nombre' => 'Latte', 'orden' => 0]);
    }

    private function recordar(?string ...$rutas): void
    {
        foreach (array_filter($rutas) as $ruta) {
            $this->creados[] = $ruta;
        }
    }

    public function test_subir_imagen_de_promocion_genera_el_banner(): void
    {
        $this->login();
        $promo = Promocion::create(['titulo' => 'Martes de bisquet', 'fija' => true, 'activa' => true, 'orden' => 0]);

        $respuesta = $this->post("/panel/promociones/{$promo->id}/imagen", [
            'imagen' => UploadedFile::fake()->image('promo.jpg', 1600, 900),
        ])->assertOk();

        $ruta = $promo->fresh()->imagen;
        $this->recordar($ruta);

        $this->assertNotNull($ruta);
        $this->assertStringEndsWith('.webp', $ruta);
        $this->assertFileExists(public_path($ruta));
        $this->assertStringContainsString($ruta, $respuesta->json('promocion.img'));

        // El banner sale con la proporción con que se muestra en el menú.
        [$ancho, $alto] = getimagesize(public_path($ruta));
        $this->assertSame(ProcesadorImagen::PROMO_ANCHO, $ancho);
        $this->assertSame(ProcesadorImagen::PROMO_ALTO, $alto);
    }

    public function test_reemplazar_la_imagen_borra_la_anterior(): void
    {
        $this->login();
        $promo = Promocion::create(['titulo' => 'Promo', 'fija' => true, 'activa' => true, 'orden' => 0]);

        $this->post("/panel/promociones/{$promo->id}/imagen", [
            'imagen' => UploadedFile::fake()->image('uno.jpg', 1200, 800),
        ])->assertOk();
        $primera = $promo->fresh()->imagen;

        $this->post("/panel/promociones/{$promo->id}/imagen", [
            'imagen' => UploadedFile::fake()->image('dos.jpg', 1200, 800),
        ])->assertOk();
        $segunda = $promo->fresh()->imagen;
        $this->recordar($segunda);

        $this->assertNotSame($primera, $segunda);
        $this->assertFileDoesNotExist(public_path($primera));
        $this->assertFileExists(public_path($segunda));
    }

    public function test_quitar_la_imagen_borra_el_archivo(): void
    {
        $this->login();
        $promo = Promocion::create(['titulo' => 'Promo', 'fija' => true, 'activa' => true, 'orden' => 0]);

        $this->post("/panel/promociones/{$promo->id}/imagen", [
            'imagen' => UploadedFile::fake()->image('promo.jpg', 1200, 800),
        ])->assertOk();
        $ruta = $promo->fresh()->imagen;

        $this->deleteJson("/panel/promociones/{$promo->id}/imagen")->assertOk();

        $this->assertNull($promo->fresh()->imagen);
        $this->assertFileDoesNotExist(public_path($ruta));
    }

    public function test_borrar_la_promocion_borra_su_imagen(): void
    {
        $this->login();
        $promo = Promocion::create(['titulo' => 'Promo', 'fija' => true, 'activa' => true, 'orden' => 0]);

        $this->post("/panel/promociones/{$promo->id}/imagen", [
            'imagen' => UploadedFile::fake()->image('promo.jpg', 1200, 800),
        ])->assertOk();
        $ruta = $promo->fresh()->imagen;

        $this->deleteJson("/panel/promociones/{$promo->id}")->assertOk();

        $this->assertFileDoesNotExist(public_path($ruta));
        $this->assertSame(0, Promocion::count());
    }

    public function test_la_promocion_rechaza_un_archivo_que_no_es_imagen(): void
    {
        $this->login();
        $promo = Promocion::create(['titulo' => 'Promo', 'fija' => true, 'activa' => true, 'orden' => 0]);

        $this->post("/panel/promociones/{$promo->id}/imagen", [
            'imagen' => UploadedFile::fake()->create('lista.pdf', 40, 'application/pdf'),
        ])->assertStatus(302);

        $this->assertNull($promo->fresh()->imagen);
    }

    public function test_el_encuadre_recorta_la_foto_del_producto(): void
    {
        $this->login();
        $producto = $this->producto();

        // Cuarto superior izquierdo de una imagen de 1000×1000.
        $this->post("/panel/productos/{$producto->id}/foto", [
            'foto'    => UploadedFile::fake()->image('foto.jpg', 1000, 1000),
            'recorte' => ['x' => 0, 'y' => 0, 'w' => 0.25, 'h' => 0.25],
        ])->assertOk();

        $producto->refresh();
        $this->recordar($producto->foto, $producto->foto_thumb);

        // 250px de recorte: scaleDown(800) no agranda, así que se queda en 250.
        [$ancho, $alto] = getimagesize(public_path($producto->foto));
        $this->assertSame(250, $ancho);
        $this->assertSame(250, $alto);

        [$tAncho, $tAlto] = getimagesize(public_path($producto->foto_thumb));
        $this->assertSame(200, $tAncho);
        $this->assertSame(200, $tAlto);
    }

    public function test_sin_encuadre_se_guarda_la_imagen_completa(): void
    {
        $this->login();
        $producto = $this->producto();

        $this->post("/panel/productos/{$producto->id}/foto", [
            'foto' => UploadedFile::fake()->image('foto.jpg', 400, 300),
        ])->assertOk();

        $producto->refresh();
        $this->recordar($producto->foto, $producto->foto_thumb);

        [$ancho, $alto] = getimagesize(public_path($producto->foto));
        $this->assertSame(400, $ancho);
        $this->assertSame(300, $alto);
    }

    public function test_el_encuadre_fuera_de_rango_se_rechaza(): void
    {
        $this->login();
        $producto = $this->producto();

        $this->postJson("/panel/productos/{$producto->id}/foto", [
            'foto'    => UploadedFile::fake()->image('foto.jpg', 800, 800),
            'recorte' => ['x' => 0, 'y' => 0, 'w' => 4, 'h' => 0.5],
        ])->assertStatus(422)->assertJsonValidationErrors('recorte.w');
    }

    public function test_el_encuadre_del_borde_no_se_sale_de_la_imagen(): void
    {
        $this->login();
        $producto = $this->producto();

        // Pegado a la esquina inferior derecha: x + w = 1 exacto.
        $this->post("/panel/productos/{$producto->id}/foto", [
            'foto'    => UploadedFile::fake()->image('foto.jpg', 900, 600),
            'recorte' => ['x' => 0.5, 'y' => 0.5, 'w' => 0.5, 'h' => 0.5],
        ])->assertOk();

        $producto->refresh();
        $this->recordar($producto->foto, $producto->foto_thumb);

        [$ancho, $alto] = getimagesize(public_path($producto->foto));
        $this->assertSame(450, $ancho);
        $this->assertSame(300, $alto);
    }

    public function test_el_logo_acepta_encuadre(): void
    {
        $this->login();

        $url = $this->post('/panel/ajustes/logo', [
            'logo'    => UploadedFile::fake()->image('logo.png', 800, 800),
            'recorte' => ['x' => 0.25, 'y' => 0.25, 'w' => 0.5, 'h' => 0.5],
        ])->assertOk()->json('url');

        $ruta = 'uploads/marca/'.basename($url);
        $this->recordar($ruta);

        [$ancho, $alto] = getimagesize(public_path($ruta));
        $this->assertSame(400, $ancho);
        $this->assertSame(400, $alto);
    }

    public function test_el_limite_de_subida_respeta_al_php_ini(): void
    {
        $limite = ProcesadorImagen::maximoKb();

        // No tiene sentido aceptar más de lo que PHP deja pasar: descartaría el
        // archivo antes de llegar a Laravel y el error sería incomprensible.
        $this->assertLessThanOrEqual(8192, $limite);
        $this->assertGreaterThanOrEqual(256, $limite);

        $php = (int) ini_get('upload_max_filesize');
        if ($php > 0 && str_ends_with(strtolower((string) ini_get('upload_max_filesize')), 'm')) {
            $this->assertLessThanOrEqual($php * 1024, $limite);
        }
    }

    public function test_el_panel_le_dice_al_navegador_cuanto_puede_pesar(): void
    {
        $this->login();

        $this->get('/panel')
            ->assertOk()
            ->assertSee('maxSubidaKb', false)
            ->assertSee((string) ProcesadorImagen::maximoKb(), false);
    }

    public function test_una_imagen_demasiado_pesada_explica_el_motivo(): void
    {
        $this->login();
        $promo = Promocion::create(['titulo' => 'Promo', 'fija' => true, 'activa' => true, 'orden' => 0]);

        $pesada = UploadedFile::fake()->create('enorme.jpg', ProcesadorImagen::maximoKb() + 1024, 'image/jpeg');

        $this->postJson("/panel/promociones/{$promo->id}/imagen", ['imagen' => $pesada])
            ->assertStatus(422)
            ->assertJsonValidationErrors('imagen');

        $this->assertNull($promo->fresh()->imagen);
    }

    public function test_las_imagenes_exigen_autenticacion(): void
    {
        $promo = Promocion::create(['titulo' => 'Promo', 'fija' => true, 'activa' => true, 'orden' => 0]);

        $this->postJson("/panel/promociones/{$promo->id}/imagen", [])->assertUnauthorized();
        $this->deleteJson("/panel/promociones/{$promo->id}/imagen")->assertUnauthorized();
    }
}
