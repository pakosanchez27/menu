<?php

namespace App\Services;

use App\Models\DiaEspecial;
use App\Models\Horario;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Todo lo que tiene que ver con "¿está abierto?".
 *
 * Reúne el horario semanal y los días especiales (festivos, posadas, cierres
 * por vacaciones) en un solo lugar, para que el menú público, el panel y los
 * tests respondan siempre lo mismo. Antes esto estaba escrito a mano en tres
 * archivos distintos.
 */
class Agenda
{
    private ?Collection $horarios = null;

    private ?Collection $especiales = null;

    /** Los 7 días en orden (lunes → domingo). Rellena los que falten como cerrados. */
    public function horarios(): Collection
    {
        return $this->horarios ??= Horario::orderBy('dia')->get()
            ->keyBy('dia')
            ->pipe(fn (Collection $guardados) => collect(array_keys(Horario::DIAS))
                ->map(fn (int $dia) => $guardados->get($dia) ?? new Horario([
                    'dia' => $dia, 'abre' => null, 'cierra' => null, 'cerrado' => true,
                ]))
                ->values());
    }

    /** Días especiales indexados por 'Y-m-d'. */
    public function especiales(): Collection
    {
        return $this->especiales ??= DiaEspecial::all()
            ->keyBy(fn (DiaEspecial $d) => $d->fecha->format('Y-m-d'));
    }

    public function especialDe(CarbonInterface $fecha): ?DiaEspecial
    {
        return $this->especiales()->get($fecha->format('Y-m-d'));
    }

    /**
     * Franja de apertura de una fecha concreta, o null si ese día no se abre.
     * El día especial pisa al horario semanal.
     *
     * @return array{abre:string, cierra:string}|null
     */
    private function franja(CarbonInterface $fecha): ?array
    {
        $fuente = $this->especialDe($fecha)
            ?? $this->horarios()->firstWhere('dia', $fecha->isoWeekday());

        if (! $fuente || $fuente->cerrado || ! $fuente->abre || ! $fuente->cierra) {
            return null;
        }

        return ['abre' => $fuente->abre, 'cierra' => $fuente->cierra];
    }

    /**
     * ¿Está abierto en este momento? Contempla franjas que cruzan medianoche
     * (abre 18:00, cierra 02:00): a la 01:00 sigue abierto por el día anterior.
     */
    public function estaAbierto(?CarbonInterface $momento = null): bool
    {
        $momento ??= now();
        $hm = $momento->format('H:i');

        $hoy = $this->franja($momento);
        if ($hoy) {
            $cruza = $hoy['cierra'] <= $hoy['abre'];
            if ($cruza ? $hm >= $hoy['abre'] : ($hm >= $hoy['abre'] && $hm < $hoy['cierra'])) {
                return true;
            }
        }

        $ayer = $this->franja($momento->copy()->subDay());
        if ($ayer && $ayer['cierra'] <= $ayer['abre'] && $hm < $ayer['cierra']) {
            return true;
        }

        return false;
    }

    /**
     * Estado para la píldora del encabezado: si está abierto, a qué hora cierra;
     * si no, cuándo vuelve a abrir (y por qué está cerrado, si es festivo).
     *
     * @return array{abierto:bool, etiqueta:string, detalle:string}
     */
    public function estado(?CarbonInterface $momento = null): array
    {
        $momento ??= now();
        $abierto = $this->estaAbierto($momento);

        if ($abierto) {
            $franja = $this->franja($momento) ?? $this->franja($momento->copy()->subDay());

            return [
                'abierto'  => true,
                'etiqueta' => 'Abierto ahora',
                'detalle'  => 'Cierra a las '.Horario::hora($franja['cierra']),
            ];
        }

        $especial = $this->especialDe($momento);
        $motivo = $especial && $especial->cerrado ? "Cerrado por {$especial->motivo}" : 'Cerrado ahora';

        return [
            'abierto'  => false,
            'etiqueta' => 'Cerrado ahora',
            'detalle'  => trim($motivo.' · '.$this->proximaApertura($momento), ' ·'),
        ];
    }

    /** 'Abre hoy a las 8:00' / 'Abre mañana a las 9:00' / 'Abre el lunes a las 8:00'. */
    private function proximaApertura(CarbonInterface $desde): string
    {
        for ($i = 0; $i <= 7; $i++) {
            $dia = $desde->copy()->addDays($i)->startOfDay();
            $franja = $this->franja($dia);
            if (! $franja) {
                continue;
            }
            // Hoy solo cuenta si la apertura aún no ha pasado.
            if ($i === 0 && $desde->format('H:i') >= $franja['abre']) {
                continue;
            }

            $cuando = match ($i) {
                0 => 'hoy',
                1 => 'mañana',
                default => 'el '.mb_strtolower(Horario::DIAS[$dia->isoWeekday()]),
            };

            return "Abre {$cuando} a las ".Horario::hora($franja['abre']);
        }

        return '';
    }

    /**
     * Horario para el pie del menú, agrupando días seguidos con el mismo rango:
     * [['Lunes a viernes', '8:00 — 22:00'], ['Sábado', '9:00 — 23:00'], …]
     *
     * @return array<int, array{0:string, 1:string}>
     */
    public function paraMenu(): array
    {
        $tramos = [];

        foreach ($this->horarios() as $h) {
            $clave = $h->cerrado ? 'cerrado' : "{$h->abre}-{$h->cierra}";
            $ultimo = end($tramos);

            if ($ultimo && $ultimo['clave'] === $clave) {
                $tramos[array_key_last($tramos)]['fin'] = $h;
            } else {
                $tramos[] = ['clave' => $clave, 'ini' => $h, 'fin' => $h];
            }
        }

        return array_map(function (array $t) {
            $largo = $t['fin']->dia - $t['ini']->dia;
            $union = $largo === 1 ? ' y ' : ' a ';
            $dias = $largo === 0
                ? $t['ini']->nombreDia()
                : $t['ini']->nombreDia().$union.mb_strtolower($t['fin']->nombreDia());

            return [$dias, $t['ini']->rango()];
        }, $tramos);
    }

    /**
     * Horario en el formato de schema.org ("Mo-Fr 08:00-22:00"), para que
     * Google pueda mostrar si la cafetería está abierta en los resultados.
     *
     * @return array<int, string>
     */
    public function paraSchema(): array
    {
        $abrev = [1 => 'Mo', 2 => 'Tu', 3 => 'We', 4 => 'Th', 5 => 'Fr', 6 => 'Sa', 7 => 'Su'];
        $salida = [];
        $tramo = null;

        foreach ($this->horarios() as $h) {
            if ($h->cerrado || ! $h->abre || ! $h->cierra) {
                $tramo = null;

                continue;
            }

            $clave = "{$h->abre}-{$h->cierra}";
            if ($tramo && $tramo['clave'] === $clave) {
                $tramo['fin'] = $h->dia;
                $salida[$tramo['i']] = $this->lineaSchema($abrev, $tramo);
            } else {
                $tramo = ['clave' => $clave, 'ini' => $h->dia, 'fin' => $h->dia, 'i' => count($salida)];
                $salida[] = $this->lineaSchema($abrev, $tramo);
            }
        }

        return $salida;
    }

    private function lineaSchema(array $abrev, array $tramo): string
    {
        $dias = $tramo['ini'] === $tramo['fin']
            ? $abrev[$tramo['ini']]
            : $abrev[$tramo['ini']].'-'.$abrev[$tramo['fin']];

        return $dias.' '.$tramo['clave'];
    }

    /** Próximos festivos/cierres, para avisarle al cliente en el menú. */
    public function proximosEspeciales(int $limite = 3): Collection
    {
        return $this->especiales()
            ->filter(fn (DiaEspecial $d) => $d->fecha->gte(now()->startOfDay()))
            ->sortBy(fn (DiaEspecial $d) => $d->fecha->timestamp)
            ->take($limite)
            ->values();
    }
}
