<?php

namespace App\Support;

class Whatsapp
{
    /** Lada de país por defecto (México). */
    public const LADA = '52';

    /**
     * Número en el formato que exige wa.me: solo dígitos y con lada de país.
     *
     * El dueño escribe el teléfono como quiera ("55 1234 5678", "(55) 1234-5678")
     * y aquí se normaliza. Sin la lada el enlace de WhatsApp no abre nada, que
     * es justo lo que pasaba con el valor de ejemplo del panel.
     */
    public static function numero(?string $numero, ?string $lada = null): string
    {
        $lada = preg_replace('/\D/', '', (string) $lada) ?: self::LADA;
        $digitos = preg_replace('/\D/', '', (string) $numero);

        if ($digitos === '') {
            return '';
        }

        // Ya venía con la lada escrita (ej. "52 55 1234 5678"): no se duplica.
        if (str_starts_with($digitos, $lada) && strlen($digitos) > 10) {
            return $digitos;
        }

        return $lada.ltrim($digitos, '0');
    }

    /**
     * ¿El número da para armar un enlace? Un teléfono nacional son 10 dígitos,
     * más la lada. Por debajo de eso wa.me devuelve error.
     */
    public static function valido(?string $numero, ?string $lada = null): bool
    {
        $n = self::numero($numero, $lada);

        return strlen($n) >= 11 && strlen($n) <= 15;
    }

    /**
     * Enlace completo a la conversación, o null si el número no sirve.
     * Devolver null permite a la vista esconder el botón en vez de enseñar
     * uno que lleva a un error.
     */
    public static function enlace(?string $numero, ?string $lada = null, ?string $mensaje = null): ?string
    {
        if (! self::valido($numero, $lada)) {
            return null;
        }

        $url = 'https://wa.me/'.self::numero($numero, $lada);

        return $mensaje ? $url.'?text='.rawurlencode($mensaje) : $url;
    }
}
