<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioDuenoSeeder extends Seeder
{
    /**
     * Crea (o actualiza) el usuario administrador del panel.
     * Idempotente: se puede re-ejecutar sin duplicar.
     *
     * IMPORTANTE: cambia la contraseña antes de producción.
     */
    public function run(): void
    {
        // El nombre del negocio no vive aquí sino en los ajustes (lo edita el
        // dueño desde el panel): este es solo el nombre de la cuenta.
        User::updateOrCreate(
            ['email' => 'javier.sanchezjps27@gmail.com'],
            [
                'name'     => 'Dueño',
                'password' => Hash::make('cafe1234'),
            ]
        );
    }
}
