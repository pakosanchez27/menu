<?php

namespace Tests\Feature;

use App\Models\DiaEspecial;
use App\Models\Horario;
use App\Models\User;
use App\Services\Agenda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HorariosTest extends TestCase
{
    use RefreshDatabase;

    private function dueno(): User
    {
        return User::factory()->create();
    }

    /** Deja un único horario para todos los días de la semana. */
    private function todaLaSemana(string $abre, string $cierra): void
    {
        foreach (array_keys(Horario::DIAS) as $dia) {
            Horario::updateOrCreate(['dia' => $dia], [
                'abre' => $abre, 'cierra' => $cierra, 'cerrado' => false,
            ]);
        }
    }

    public function test_la_migracion_deja_los_siete_dias(): void
    {
        $this->assertCount(7, (new Agenda())->horarios());
        $this->assertSame('08:00', Horario::where('dia', 1)->value('abre'));
        $this->assertSame('20:00', Horario::where('dia', 7)->value('cierra'));
    }

    public function test_abierto_y_cerrado_segun_la_hora(): void
    {
        $this->todaLaSemana('08:00', '22:00');
        $agenda = new Agenda();

        $this->assertTrue($agenda->estaAbierto(Carbon::parse('2026-07-24 12:00')));
        $this->assertFalse($agenda->estaAbierto(Carbon::parse('2026-07-24 07:59')));
        // A la hora exacta de cierre ya está cerrado.
        $this->assertFalse($agenda->estaAbierto(Carbon::parse('2026-07-24 22:00')));
    }

    public function test_un_dia_cerrado_no_abre(): void
    {
        $this->todaLaSemana('08:00', '22:00');
        Horario::where('dia', 5)->update(['cerrado' => true]);   // viernes de descanso

        // 2026-07-24 es viernes.
        $this->assertFalse((new Agenda())->estaAbierto(Carbon::parse('2026-07-24 12:00')));
    }

    public function test_franja_que_cruza_medianoche(): void
    {
        $this->todaLaSemana('18:00', '02:00');
        $agenda = new Agenda();

        $this->assertTrue($agenda->estaAbierto(Carbon::parse('2026-07-24 19:00')));
        $this->assertTrue($agenda->estaAbierto(Carbon::parse('2026-07-24 23:59')));
        // 01:00 del sábado: sigue abierto por la franja del viernes.
        $this->assertTrue($agenda->estaAbierto(Carbon::parse('2026-07-25 01:00')));
        $this->assertFalse($agenda->estaAbierto(Carbon::parse('2026-07-25 03:00')));
    }

    public function test_dia_especial_cerrado_pisa_al_horario_semanal(): void
    {
        $this->todaLaSemana('08:00', '22:00');
        DiaEspecial::create([
            'fecha' => '2026-12-25', 'motivo' => 'Navidad', 'cerrado' => true,
        ]);

        $agenda = new Agenda();
        $this->assertFalse($agenda->estaAbierto(Carbon::parse('2026-12-25 12:00')));
        $this->assertTrue($agenda->estaAbierto(Carbon::parse('2026-12-26 12:00')));

        $estado = $agenda->estado(Carbon::parse('2026-12-25 12:00'));
        $this->assertFalse($estado['abierto']);
        $this->assertStringContainsString('Navidad', $estado['detalle']);
    }

    public function test_dia_especial_con_horario_reducido(): void
    {
        $this->todaLaSemana('08:00', '22:00');
        DiaEspecial::create([
            'fecha' => '2026-12-24', 'motivo' => 'Nochebuena',
            'cerrado' => false, 'abre' => '08:00', 'cierra' => '14:00',
        ]);

        $agenda = new Agenda();
        $this->assertTrue($agenda->estaAbierto(Carbon::parse('2026-12-24 10:00')));
        $this->assertFalse($agenda->estaAbierto(Carbon::parse('2026-12-24 16:00')));
    }

    public function test_el_resumen_agrupa_dias_seguidos_iguales(): void
    {
        // Horario de fábrica: L-V igual, sábado y domingo distintos.
        $this->assertSame([
            ['Lunes a viernes', '8:00 — 22:00'],
            ['Sábado', '9:00 — 23:00'],
            ['Domingo', '9:00 — 20:00'],
        ], (new Agenda())->paraMenu());
    }

    public function test_el_resumen_une_dos_dias_seguidos_con_y(): void
    {
        $this->todaLaSemana('08:00', '22:00');
        foreach ([6, 7] as $dia) {
            Horario::where('dia', $dia)->update(['abre' => '09:00', 'cierra' => '14:00']);
        }

        $this->assertSame([
            ['Lunes a viernes', '8:00 — 22:00'],
            ['Sábado y domingo', '9:00 — 14:00'],
        ], (new Agenda())->paraMenu());
    }

    public function test_el_dueno_guarda_el_horario_de_la_semana(): void
    {
        $horarios = collect(array_keys(Horario::DIAS))->map(fn ($dia) => [
            'dia' => $dia, 'abre' => '07:30', 'cierra' => '21:00', 'cerrado' => $dia === 7,
        ])->all();

        $this->actingAs($this->dueno())
            ->putJson('/panel/horarios', ['horarios' => $horarios])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame('07:30', Horario::where('dia', 1)->value('abre'));
        $domingo = Horario::where('dia', 7)->first();
        $this->assertTrue($domingo->cerrado);
        $this->assertNull($domingo->abre);
    }

    public function test_un_dia_abierto_exige_sus_horas(): void
    {
        $horarios = collect(array_keys(Horario::DIAS))->map(fn ($dia) => [
            'dia' => $dia, 'abre' => null, 'cierra' => null, 'cerrado' => false,
        ])->all();

        $this->actingAs($this->dueno())
            ->putJson('/panel/horarios', ['horarios' => $horarios])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['horarios.0.abre', 'horarios.0.cierra']);
    }

    public function test_el_panel_muestra_horarios_y_dias_especiales(): void
    {
        DiaEspecial::create(['fecha' => '2026-12-25', 'motivo' => 'Navidad', 'cerrado' => true]);

        $this->actingAs($this->dueno())
            ->get('/panel')
            ->assertOk()
            ->assertSee('Días festivos y horarios especiales')
            ->assertSee('Agregar día especial')
            ->assertSee('Navidad')            // llega en window.__PANEL.ESPECIALES
            ->assertSee('Lunes a viernes');   // resumen del horario
    }

    public function test_no_acepta_cierre_igual_a_la_apertura(): void
    {
        $horarios = collect(array_keys(Horario::DIAS))->map(fn ($dia) => [
            'dia' => $dia, 'abre' => '09:00', 'cierra' => '09:00', 'cerrado' => false,
        ])->all();

        $this->actingAs($this->dueno())
            ->putJson('/panel/horarios', ['horarios' => $horarios])
            ->assertStatus(422)
            ->assertJsonValidationErrors('horarios.0.cierra');
    }

    public function test_alta_y_baja_de_un_dia_especial(): void
    {
        $dueno = $this->dueno();

        $id = $this->actingAs($dueno)
            ->postJson('/panel/horarios/especiales', [
                'fecha' => '2026-09-16', 'motivo' => 'Día de la Independencia', 'cerrado' => true,
            ])
            ->assertStatus(201)
            ->json('dia.id');

        $this->assertDatabaseHas('dias_especiales', ['motivo' => 'Día de la Independencia']);
        $this->assertSame('2026-09-16', DiaEspecial::first()->fecha->format('Y-m-d'));

        // Repetir la fecha la actualiza, no la duplica.
        $this->actingAs($dueno)->postJson('/panel/horarios/especiales', [
            'fecha' => '2026-09-16', 'motivo' => 'Fiestas patrias', 'cerrado' => true,
        ])->assertStatus(201);
        $this->assertSame(1, DiaEspecial::count());
        $this->assertSame('Fiestas patrias', DiaEspecial::first()->motivo);

        $this->actingAs($dueno)->deleteJson("/panel/horarios/especiales/{$id}")->assertOk();
        $this->assertSame(0, DiaEspecial::count());
    }

    public function test_los_horarios_exigen_autenticacion(): void
    {
        $this->putJson('/panel/horarios', ['horarios' => []])->assertUnauthorized();
        $this->postJson('/panel/horarios/especiales', [])->assertUnauthorized();
    }

    public function test_el_menu_publico_muestra_el_horario_y_los_festivos(): void
    {
        DiaEspecial::create(['fecha' => now()->addDays(3)->toDateString(),
            'motivo' => 'Posada', 'cerrado' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Lunes a viernes')
            ->assertSee('8:00 — 22:00')
            ->assertSee('Posada');
    }
}
