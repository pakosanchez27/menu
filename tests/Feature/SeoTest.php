<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\DiaEspecial;
use App\Models\Horario;
use App\Services\Agenda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    /** Extrae el bloque de datos estructurados de la página. */
    private function datosEstructurados(string $html): array
    {
        $this->assertMatchesRegularExpression(
            '#<script type="application/ld\+json">(.+?)</script>#s', $html,
            'La página debería incluir datos estructurados.'
        );
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $m);

        $datos = json_decode($m[1], true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'El JSON-LD debe ser válido.');

        return $datos;
    }

    public function test_la_portada_lleva_metadatos_para_compartir(): void
    {
        Ajuste::updateOrCreate(['clave' => 'nombre'], ['valor' => 'La tierra del café']);
        Ajuste::updateOrCreate(['clave' => 'frase'], ['valor' => 'Café de especialidad en Neza']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta property="og:title" content="La tierra del café — Menú">', false)
            ->assertSee('<meta property="og:description" content="Café de especialidad en Neza">', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('name="twitter:card"', false);
    }

    public function test_los_datos_estructurados_incluyen_el_horario(): void
    {
        $datos = $this->datosEstructurados($this->get('/')->getContent());

        $this->assertSame('CafeOrCoffeeShop', $datos['@type']);
        $this->assertSame(url('/'), $datos['url']);
        $this->assertSame(
            ['Mo-Fr 08:00-22:00', 'Sa 09:00-23:00', 'Su 09:00-20:00'],
            $datos['openingHours']
        );
    }

    public function test_el_horario_de_schema_omite_los_dias_cerrados(): void
    {
        Horario::where('dia', 7)->update(['cerrado' => true, 'abre' => null, 'cierra' => null]);

        $this->assertSame(
            ['Mo-Fr 08:00-22:00', 'Sa 09:00-23:00'],
            (new Agenda())->paraSchema()
        );
    }

    public function test_los_datos_estructurados_llevan_el_telefono_si_lo_hay(): void
    {
        Ajuste::updateOrCreate(['clave' => 'whatsapp'], ['valor' => '55 1234 5678']);

        $datos = $this->datosEstructurados($this->get('/')->getContent());

        $this->assertSame('+525512345678', $datos['telephone']);
    }

    public function test_sin_telefono_no_se_inventa_el_campo(): void
    {
        $datos = $this->datosEstructurados($this->get('/')->getContent());

        $this->assertArrayNotHasKey('telephone', $datos);
    }

    public function test_las_fuentes_no_bloquean_el_pintado(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('media="print" onload="this.media=\'all\'"', false)
            ->assertSee('<noscript><link rel="stylesheet"', false);
    }

    public function test_el_menu_publico_manda_cabeceras_de_cache(): void
    {
        $respuesta = $this->get('/')->assertOk();

        $this->assertStringContainsString('max-age=60', $respuesta->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', $respuesta->headers->get('Cache-Control'));
        $this->assertNotNull($respuesta->headers->get('ETag'));
    }

    public function test_el_panel_no_se_indexa(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Disallow: /panel', $robots);
        $this->assertStringContainsString('Disallow: /login', $robots);
    }

    public function test_una_direccion_con_html_no_rompe_el_json(): void
    {
        Ajuste::updateOrCreate(['clave' => 'direccion'], ['valor' => 'Av. </script><b>Centro 123']);
        DiaEspecial::create(['fecha' => '2026-12-25', 'motivo' => 'Navidad', 'cerrado' => true]);

        $datos = $this->datosEstructurados($this->get('/')->getContent());

        $this->assertSame('Av. </script><b>Centro 123', $datos['address']['streetAddress']);
    }
}
