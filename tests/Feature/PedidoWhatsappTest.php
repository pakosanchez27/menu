<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\Producto;
use App\Models\User;
use App\Models\Variante;
use App\Support\Whatsapp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidoWhatsappTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $nombre = 'Capuchino'): Producto
    {
        $grupo = Grupo::create(['nombre' => 'Café', 'slug' => 'cafe', 'orden' => 0]);
        $cat = Categoria::create(['grupo_id' => $grupo->id, 'nombre' => 'Clásicos', 'orden' => 0]);
        $prod = Producto::create(['categoria_id' => $cat->id, 'nombre' => $nombre, 'orden' => 0]);
        Variante::create(['producto_id' => $prod->id, 'etiqueta' => '', 'precio' => 63, 'orden' => 0]);

        return $prod;
    }

    private function conNumero(string $numero = '55 1234 5678', string $lada = '52'): void
    {
        Ajuste::updateOrCreate(['clave' => 'whatsapp'], ['valor' => $numero]);
        Ajuste::updateOrCreate(['clave' => 'wa_lada'], ['valor' => $lada]);
    }

    /* ---------------- normalización del número ---------------- */

    public function test_le_pone_la_lada_a_un_numero_nacional(): void
    {
        $this->assertSame('525512345678', Whatsapp::numero('55 1234 5678'));
        $this->assertSame('525512345678', Whatsapp::numero('(55) 1234-5678'));
        $this->assertSame('525512345678', Whatsapp::numero('+52 55 1234 5678'));
    }

    public function test_no_duplica_una_lada_ya_escrita(): void
    {
        $this->assertSame('525512345678', Whatsapp::numero('525512345678'));
    }

    public function test_respeta_otra_lada_de_pais(): void
    {
        $this->assertSame('13055551234', Whatsapp::numero('305 555 1234', '1'));
    }

    public function test_rechaza_numeros_incompletos(): void
    {
        // El valor de ejemplo del panel: 10 dígitos, pero sin lada no abre nada.
        $this->assertTrue(Whatsapp::valido('55 0000 0000'));
        $this->assertFalse(Whatsapp::valido('1234'));
        $this->assertFalse(Whatsapp::valido(''));
        $this->assertFalse(Whatsapp::valido(null));
        $this->assertNull(Whatsapp::enlace('1234'));
    }

    public function test_el_enlace_lleva_el_mensaje_codificado(): void
    {
        $enlace = Whatsapp::enlace('55 1234 5678', '52', '¡Hola! Quiero pedir');

        $this->assertStringStartsWith('https://wa.me/525512345678?text=', $enlace);
        $this->assertStringContainsString(rawurlencode('¡Hola! Quiero pedir'), $enlace);
    }

    /* ---------------- menú público ---------------- */

    public function test_sin_whatsapp_no_aparece_el_boton_de_pedidos(): void
    {
        $this->producto();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Pedir por WhatsApp')
            ->assertDontSee('id="fab"', false);
    }

    public function test_con_whatsapp_valido_aparece_el_pedido(): void
    {
        $this->producto();
        $this->conNumero();

        $this->get('/')
            ->assertOk()
            ->assertSee('Pedir por WhatsApp')
            ->assertSee('525512345678', false)
            ->assertSee('Mi pedido');
    }

    public function test_un_numero_incompleto_no_pinta_el_boton(): void
    {
        $this->producto();
        $this->conNumero('123');

        $this->get('/')->assertOk()->assertDontSee('Pedir por WhatsApp');
    }

    public function test_cada_producto_lleva_sus_precios_para_el_pedido(): void
    {
        $prod = $this->producto('Latte');
        $prod->variantes()->delete();
        Variante::create(['producto_id' => $prod->id, 'etiqueta' => 'Caliente', 'precio' => 69, 'orden' => 0]);
        Variante::create(['producto_id' => $prod->id, 'etiqueta' => 'Frío', 'precio' => 94, 'orden' => 1]);
        $this->conNumero();

        $html = $this->get('/')->assertOk()->getContent();

        // El botón + de la tarjeta lleva las variantes con su precio.
        $this->assertStringContainsString('Agregar Latte al pedido', $html);
        $this->assertStringContainsString('Caliente', $html);
        $this->assertStringContainsString('94', $html);
    }

    public function test_un_producto_agotado_no_se_puede_pedir(): void
    {
        $prod = $this->producto('Agotadito');
        $prod->update(['disponible' => false]);
        $this->conNumero();

        $this->get('/')
            ->assertOk()
            ->assertSee('Agotado')
            ->assertDontSee('Agregar Agotadito al pedido');
    }

    /* ---------------- panel ---------------- */

    public function test_el_panel_guarda_lada_y_numero(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson('/panel/ajustes', ['whatsapp' => '55 1234 5678', 'wa_lada' => '52'])
            ->assertOk()
            ->assertJson(['wa' => ['valido' => true, 'numero' => '525512345678']]);

        $this->assertSame('55 1234 5678', Ajuste::where('clave', 'whatsapp')->value('valor'));
        $this->assertSame('52', Ajuste::where('clave', 'wa_lada')->value('valor'));
    }

    public function test_el_panel_avisa_si_el_numero_no_sirve(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson('/panel/ajustes', ['whatsapp' => '123', 'wa_lada' => '52'])
            ->assertOk()
            ->assertJson(['wa' => ['valido' => false]]);
    }

    public function test_el_panel_rechaza_letras_en_el_telefono(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson('/panel/ajustes', ['whatsapp' => 'llámanos al bar'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('whatsapp');
    }
}
