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
        User::updateOrCreate(
            ['email' => 'javier.sanchezjps27@gmail.com'],
            [
                'name'     => 'La tierra del café',
                'password' => Hash::make('cafe1234'),
            ]
        );
    }
}
