<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Horarios reales editables desde el panel.
     *
     * Las horas se guardan como string 'HH:MM' en vez de columna TIME: el
     * panel manda exactamente eso (<input type="time">), el menú lo imprime
     * tal cual y se compara con string sin conversiones. Evita que MySQL y
     * SQLite (tests) devuelvan formatos distintos.
     */
    public function up(): void
    {
        Schema::create('horarios', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('dia')->unique();   // 1 = lunes … 7 = domingo (isoWeekday)
            $t->string('abre', 5)->nullable();          // '08:00'
            $t->string('cierra', 5)->nullable();        // '22:00'
            $t->boolean('cerrado')->default(false);     // día de descanso
            $t->timestamps();
        });

        // Días festivos y horarios especiales: pisan al horario semanal en su fecha.
        Schema::create('dias_especiales', function (Blueprint $t) {
            $t->id();
            $t->date('fecha')->unique();
            $t->string('motivo');                       // 'Navidad', 'Posada del barrio'…
            $t->boolean('cerrado')->default(true);      // false = abre, pero con otro horario
            $t->string('abre', 5)->nullable();
            $t->string('cierra', 5)->nullable();
            $t->timestamps();
            $t->index('fecha', 'dias_especiales_fecha_idx');
        });

        // Semilla con el horario que estaba escrito a mano en el código.
        $ahora = now();
        DB::table('horarios')->insert(
            collect([
                1 => ['08:00', '22:00'], 2 => ['08:00', '22:00'], 3 => ['08:00', '22:00'],
                4 => ['08:00', '22:00'], 5 => ['08:00', '22:00'],
                6 => ['09:00', '23:00'],
                7 => ['09:00', '20:00'],
            ])->map(fn ($h, $dia) => [
                'dia' => $dia, 'abre' => $h[0], 'cierra' => $h[1], 'cerrado' => false,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ])->values()->all()
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('dias_especiales');
        Schema::dropIfExists('horarios');
    }
};
