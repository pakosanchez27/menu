<?php

namespace App\Providers;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\GrupoOpcion;
use App\Models\Opcion;
use App\Models\Producto;
use App\Models\Variante;
use App\Observers\InvalidaMenu;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Invalida el caché del menú público al cambiar cualquier pieza del menú.
        // Incluye Opcion y GrupoOpcion (que el roadmap original olvidaba).
        foreach ([Producto::class, Variante::class, Categoria::class, Grupo::class,
            GrupoOpcion::class, Opcion::class] as $modelo) {
            $modelo::observe(InvalidaMenu::class);
        }

        $this->correoDeContrasena();
    }

    /**
     * El correo de "olvidé mi contraseña" en español y con el nombre del
     * negocio. El de Laravel viene en inglés y firmado como "Menucafe", que
     * no le dice nada a quien lo recibe.
     */
    private function correoDeContrasena(): void
    {
        ResetPassword::toMailUsing(function (object $usuario, string $token) {
            $negocio = $this->nombreDelNegocio();
            $minutos = config('auth.passwords.users.expire', 60);

            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $usuario->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage())
                ->subject("Restablece tu contraseña · {$negocio}")
                ->greeting('Hola')
                ->line("Pediste cambiar la contraseña del panel de {$negocio}.")
                ->action('Crear una contraseña nueva', $url)
                ->line("Este enlace vence en {$minutos} minutos.")
                ->line('Si no fuiste tú, puedes ignorar este correo: tu contraseña seguirá igual.')
                ->salutation("— {$negocio}");
        });
    }

    /**
     * Nombre configurado en el panel, con reserva por si aún no hay base de
     * datos (instalación nueva, migraciones sin correr, artisan config:cache).
     */
    private function nombreDelNegocio(): string
    {
        try {
            if (Schema::hasTable('ajustes')) {
                return Ajuste::where('clave', 'nombre')->value('valor') ?: config('app.name');
            }
        } catch (\Throwable) {
            // Sin BD disponible: se usa el nombre de la aplicación.
        }

        return config('app.name');
    }
}
