<?php

namespace App\Http\Controllers;

use App\Models\DiaEspecial;
use App\Models\Horario;
use App\Services\Agenda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HorarioController extends Controller
{
    /**
     * Guarda el horario de la semana completa (los 7 días de una vez).
     *
     * El menú público lee los horarios frescos en cada visita, así que no hay
     * caché que invalidar: el cambio se ve al instante.
     */
    public function update(Request $request)
    {
        $datos = $request->validate([
            'horarios'           => ['required', 'array', 'size:7'],
            'horarios.*.dia'     => ['required', 'integer', 'between:1,7'],
            'horarios.*.cerrado' => ['boolean'],
            'horarios.*.abre'    => ['nullable', 'date_format:H:i', 'required_if:horarios.*.cerrado,false'],
            'horarios.*.cierra'  => ['nullable', 'date_format:H:i', 'required_if:horarios.*.cerrado,false',
                'different:horarios.*.abre'],
        ], [
            'horarios.*.cierra.different' => 'La hora de cierre no puede ser igual a la de apertura.',
        ]);

        DB::transaction(function () use ($datos) {
            foreach ($datos['horarios'] as $h) {
                $cerrado = (bool) ($h['cerrado'] ?? false);
                Horario::updateOrCreate(['dia' => $h['dia']], [
                    'cerrado' => $cerrado,
                    'abre'    => $cerrado ? null : $h['abre'],
                    'cierra'  => $cerrado ? null : $h['cierra'],
                ]);
            }
        });

        // Instancia nueva: Agenda memoriza lo que lee, y ya cambiamos la BD.
        $agenda = new Agenda();

        return response()->json([
            'ok'       => true,
            'mensaje'  => 'Horarios guardados',
            'resumen'  => $agenda->paraMenu(),
            'estado'   => $agenda->estado(),
        ]);
    }

    /**
     * Crea o actualiza un día especial (festivo, cierre por vacaciones o un
     * horario distinto por un día). La fecha es única: repetirla lo actualiza.
     */
    public function especialStore(Request $request)
    {
        $datos = $request->validate([
            'fecha'   => ['required', 'date_format:Y-m-d'],
            'motivo'  => ['required', 'string', 'max:120'],
            'cerrado' => ['boolean'],
            'abre'    => ['nullable', 'date_format:H:i', 'required_if:cerrado,false'],
            'cierra'  => ['nullable', 'date_format:H:i', 'required_if:cerrado,false', 'different:abre'],
        ], [
            'cierra.different' => 'La hora de cierre no puede ser igual a la de apertura.',
        ]);

        $cerrado = (bool) ($datos['cerrado'] ?? true);

        // whereDate y no updateOrCreate(['fecha' => ...]): la columna guarda la
        // fecha con hora según el motor, así que comparar la cadena cruda no
        // encontraría la fila existente y chocaría contra el índice único.
        $dia = DiaEspecial::whereDate('fecha', $datos['fecha'])->first() ?? new DiaEspecial();

        $dia->fill([
            'fecha'   => $datos['fecha'],
            'motivo'  => $datos['motivo'],
            'cerrado' => $cerrado,
            'abre'    => $cerrado ? null : $datos['abre'],
            'cierra'  => $cerrado ? null : $datos['cierra'],
        ])->save();

        return response()->json([
            'ok'      => true,
            'mensaje' => "{$dia->motivo} guardado",
            'dia'     => $dia->paraPanel(),
        ], 201);
    }

    public function especialDestroy(DiaEspecial $especial)
    {
        $especial->delete();

        return response()->json(['ok' => true]);
    }
}
