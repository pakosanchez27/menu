<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RecuperarPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_correo_de_recuperacion_va_en_espanol_y_con_el_nombre_del_negocio(): void
    {
        Notification::fake();
        Ajuste::updateOrCreate(['clave' => 'nombre'], ['valor' => 'La tierra del café']);
        $usuario = User::factory()->create();

        $this->post('/forgot-password', ['email' => $usuario->email])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($usuario, ResetPassword::class, function ($notificacion) use ($usuario) {
            $correo = $notificacion->toMail($usuario);

            $this->assertSame('Restablece tu contraseña · La tierra del café', $correo->subject);
            $this->assertSame('Crear una contraseña nueva', $correo->actionText);
            $this->assertStringContainsString('La tierra del café', implode(' ', $correo->introLines));
            $this->assertStringContainsString('reset-password', $correo->actionUrl);

            return true;
        });
    }

    public function test_el_aviso_de_enlace_enviado_esta_en_espanol(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();

        $this->post('/forgot-password', ['email' => $usuario->email]);

        $this->assertSame(
            'Te enviamos el enlace para restablecer tu contraseña.',
            session('status')
        );
    }

    public function test_un_correo_desconocido_recibe_el_error_en_espanol(): void
    {
        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'nadie@ejemplo.com'])
            ->assertSessionHasErrors([
                'email' => 'No encontramos ninguna cuenta con ese correo.',
            ]);
    }

    public function test_sin_ajustes_usa_el_nombre_de_la_aplicacion(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();

        $this->post('/forgot-password', ['email' => $usuario->email]);

        Notification::assertSentTo($usuario, ResetPassword::class, function ($notificacion) use ($usuario) {
            $this->assertStringContainsString(config('app.name'), $notificacion->toMail($usuario)->subject);

            return true;
        });
    }
}
