<?php

namespace App\Support;

/**
 * Identidad visual de la plantilla.
 *
 * El menú público es una sola plantilla que sirve para cualquier cafetería: el
 * color, la tipografía y el redondeo no viven en el CSS sino aquí, y se
 * inyectan como variables CSS a partir de los ajustes del negocio. Esta clase
 * es la única fuente de verdad —la usan el menú, el panel y el login— y además
 * sanea los valores: lo que llega a un <style> ya pasó por aquí.
 */
class Tema
{
    /** Nombre de relleno mientras el dueño no escribe el suyo en el panel. */
    public const NOMBRE = 'Tu cafetería';

    /** Colores de arranque: neutros y cálidos, sirven para casi cualquier marca. */
    public const COLORES = [
        'color_principal' => '#241F1B',
        'color_acento'    => '#C0703C',
        'color_ingr'      => '#B0492E',
        'color_fondo'     => '#F6F4F1',
    ];

    /**
     * Parejas de tipografías. Cada una define el aire del menú: la de títulos
     * manda en la identidad y la de texto se elige por legibilidad en móvil.
     */
    public const FUENTES = [
        'moderna' => [
            'nombre'  => 'Moderna',
            'pista'   => 'Limpia y neutra. Encaja con casi cualquier marca.',
            'google'  => 'family=Manrope:wght@500;600;700;800&family=Inter:wght@300;400;500;600',
            'previa'  => ['Manrope:wght@700', 'Inter:wght@400'],
            'titulo'  => "'Manrope'",
            'texto'   => "'Inter'",
            'italica' => 'normal',
            'peso'    => '700',
            'track'   => '-.022em',
        ],
        'editorial' => [
            'nombre'  => 'Editorial',
            'pista'   => 'Serif en cursiva. Clásica, de cafetería de barrio.',
            'google'  => 'family=Playfair+Display:ital,wght@0,500;0,700;1,500;1,700&family=Jost:wght@300;400;500;600',
            'previa'  => ['Playfair+Display:ital,wght@1,700', 'Jost:wght@400'],
            'titulo'  => "'Playfair Display'",
            'texto'   => "'Jost'",
            'italica' => 'italic',
            'peso'    => '700',
            'track'   => '-.01em',
        ],
        'natural' => [
            'nombre'  => 'Natural',
            'pista'   => 'Serif suave y redondeada. Artesanal, de especialidad.',
            'google'  => 'family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Karla:wght@300;400;500;600',
            'previa'  => ['Fraunces:opsz,wght@9..144,700', 'Karla:wght@400'],
            'titulo'  => "'Fraunces'",
            'texto'   => "'Karla'",
            'italica' => 'normal',
            'peso'    => '700',
            'track'   => '-.015em',
        ],
        'urbana' => [
            'nombre'  => 'Urbana',
            'pista'   => 'Geométrica y marcada. Cafetería de ciudad, con carácter.',
            'google'  => 'family=Space+Grotesk:wght@500;600;700&family=Inter:wght@300;400;500;600',
            'previa'  => ['Space+Grotesk:wght@700', 'Inter:wght@400'],
            'titulo'  => "'Space Grotesk'",
            'texto'   => "'Inter'",
            'italica' => 'normal',
            'peso'    => '700',
            'track'   => '-.03em',
        ],
    ];

    /** Redondeo de tarjetas, fotos y píldoras. */
    public const FORMAS = [
        'recta' => [
            'nombre' => 'Recta',
            'pista'  => 'Esquinas vivas, aire de carta impresa.',
            'r'      => '3px',
            'chico'  => '2px',
            'pill'   => '7px',
        ],
        'suave' => [
            'nombre' => 'Suave',
            'pista'  => 'Redondeo discreto. El equilibrio de siempre.',
            'r'      => '14px',
            'chico'  => '10px',
            'pill'   => '99px',
        ],
        'redonda' => [
            'nombre' => 'Redonda',
            'pista'  => 'Muy redondeado, amable y actual.',
            'r'      => '26px',
            'chico'  => '16px',
            'pill'   => '99px',
        ],
    ];

    /** Modo de color. 'auto' sigue la preferencia del teléfono del cliente. */
    public const TEMAS = [
        'claro'  => ['nombre' => 'Claro', 'pista' => 'Fondo claro siempre.'],
        'oscuro' => [
            'nombre' => 'Oscuro',
            'pista'  => 'Fondo oscuro siempre. Se tiñe con tu color principal: no hace falta elegir otros colores.',
        ],
        'auto' => [
            'nombre' => 'Automático',
            'pista'  => 'Claro u oscuro según el modo del teléfono de cada cliente.',
        ],
    ];

    /**
     * Combinaciones listas para el panel: un clic y el menú entero cambia de
     * aire. Van en el orden principal, acento, destacado, fondo.
     */
    public const PALETAS = [
        ['nombre' => 'Tostado',  'colores' => ['#3B2416', '#E08A3C', '#D9542B', '#F7F4F1']],
        ['nombre' => 'Grafito',  'colores' => ['#1C1C1E', '#5F6469', '#B0492E', '#F4F4F5']],
        ['nombre' => 'Bosque',   'colores' => ['#1F2B24', '#4E9A6A', '#C2703C', '#F1F5F1']],
        ['nombre' => 'Matcha',   'colores' => ['#232B1E', '#8DAA5C', '#C56A3A', '#F5F6F0']],
        ['nombre' => 'Océano',   'colores' => ['#152331', '#3E8FB0', '#D06A45', '#F1F5F7']],
        ['nombre' => 'Rosal',    'colores' => ['#2E1F26', '#D4718A', '#B0492E', '#FBF4F5']],
        ['nombre' => 'Nocturno', 'colores' => ['#17181C', '#E0B24C', '#D96B4A', '#EFEEEC']],
    ];

    /** Nombre del negocio, con relleno si todavía no hay uno. */
    public static function nombre(iterable $ajustes = []): string
    {
        $ajustes = is_array($ajustes) ? $ajustes : iterator_to_array($ajustes);
        $nombre = trim((string) ($ajustes['nombre'] ?? ''));

        return $nombre !== '' ? $nombre : self::NOMBRE;
    }

    /** Colores del negocio ya saneados y listos para escribirse en un <style>. */
    public static function marca(iterable $ajustes = []): array
    {
        $ajustes = is_array($ajustes) ? $ajustes : iterator_to_array($ajustes);

        $color = fn (string $clave) => self::esHex($ajustes[$clave] ?? null)
            ? strtoupper((string) $ajustes[$clave])
            : self::COLORES[$clave];

        return [
            'principal' => $color('color_principal'),
            'acento'    => $color('color_acento'),
            'realce'    => $color('color_ingr'),
            'fondo'     => $color('color_fondo'),
        ];
    }

    public static function fuente(?string $clave): array
    {
        return self::FUENTES[$clave] ?? self::FUENTES['moderna'];
    }

    public static function forma(?string $clave): array
    {
        return self::FORMAS[$clave] ?? self::FORMAS['suave'];
    }

    public static function tema(?string $clave): string
    {
        return isset(self::TEMAS[$clave]) ? $clave : 'claro';
    }

    public static function urlFuentes(?string $clave): string
    {
        return 'https://fonts.googleapis.com/css2?'.self::fuente($clave)['google'].'&display=swap';
    }

    /**
     * Todas las tipografías a la vez, con un solo grosor cada una: es lo que
     * necesita la vista previa del panel para cambiar de estilo sin recargar.
     */
    public static function urlFuentesPanel(): string
    {
        $familias = array_unique(array_merge(...array_column(self::FUENTES, 'previa')));

        return 'https://fonts.googleapis.com/css2?family='
            .implode('&family=', $familias).'&display=swap';
    }

    /** Los presets que panel.js necesita para pintar la vista previa. */
    public static function paraPanel(): array
    {
        $fuentes = [];
        foreach (self::FUENTES as $clave => $f) {
            $fuentes[$clave] = [
                'titulo'  => $f['titulo'].',Georgia,system-ui,sans-serif',
                'texto'   => $f['texto'].',system-ui,sans-serif',
                'italica' => $f['italica'],
                'peso'    => $f['peso'],
                'track'   => $f['track'],
            ];
        }

        return ['fuentes' => $fuentes, 'formas' => self::FORMAS];
    }

    /** Un color hexadecimal de tres, seis u ocho dígitos. */
    public static function esHex(?string $valor): bool
    {
        return is_string($valor) && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $valor) === 1;
    }

    /**
     * Texto legible encima de un color de marca. El CSS no sabe calcular
     * luminancia, así que se resuelve aquí: sin esto, un acento amarillo
     * dejaría los chips con texto blanco ilegible.
     */
    public static function contraste(string $hex): string
    {
        [$r, $g, $b] = self::rgb($hex);

        // Luminancia relativa (WCAG 2.1) y contraste contra blanco y negro.
        $canal = function (float $c) {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };
        $l = 0.2126 * $canal($r) + 0.7152 * $canal($g) + 0.0722 * $canal($b);

        return (1.05 / ($l + 0.05)) >= (($l + 0.05) / 0.05) ? '#FFFFFF' : '#161514';
    }

    /**
     * Mezcla dos colores igual que color-mix(in srgb, $a $porcentaje, $b) del
     * CSS. Sirve para que PHP sepa qué color acabará viendo el cliente.
     */
    public static function mezclar(string $a, string $b, float $porcentaje): string
    {
        $ca = self::rgb($a);
        $cb = self::rgb($b);
        $p = max(0, min(100, $porcentaje)) / 100;

        $canal = fn (int $i) => (int) round($ca[$i] * $p + $cb[$i] * (1 - $p));

        return sprintf('#%02X%02X%02X', $canal(0), $canal(1), $canal(2));
    }

    /**
     * El fondo real del menú, ya resuelto el modo de color. En oscuro no es el
     * color principal a secas: es el mismo tono apagado que calcula el CSS, y
     * es el que debe anunciar <meta name="theme-color"> para que la barra del
     * navegador no desentone con la página.
     */
    public static function fondoVisible(iterable $ajustes, bool $oscuro): string
    {
        $marca = self::marca($ajustes);

        return $oscuro ? self::mezclar($marca['principal'], '#0D0C0B', 55) : $marca['fondo'];
    }

    /** @return array{0:float,1:float,2:float} */
    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $hex = substr($hex, 0, 6);

        return [
            (float) hexdec(substr($hex, 0, 2)),
            (float) hexdec(substr($hex, 2, 2)),
            (float) hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * Iniciales del negocio. Sustituyen al logotipo cuando todavía no hay uno:
     * es lo que se ve en la cabecera, en el login y en las fotos que faltan.
     */
    public static function monograma(?string $nombre): string
    {
        $menores = ['de', 'del', 'la', 'las', 'el', 'los', 'y', 'e', 'a', 'the', 'of'];

        $palabras = array_values(array_filter(
            preg_split('/[\s·\-–—]+/u', trim((string) $nombre)) ?: [],
            fn ($p) => $p !== ''
        ));
        $utiles = array_values(array_filter(
            $palabras,
            fn ($p) => ! in_array(mb_strtolower($p), $menores, true)
        )) ?: $palabras;

        if (! $utiles) {
            return '·';
        }

        $letras = array_map(fn ($p) => mb_substr($p, 0, 1), array_slice($utiles, 0, 2));

        return mb_strtoupper(implode('', $letras));
    }

    /**
     * Icono de la pestaña del navegador. Si el negocio subió su logotipo, ese
     * mismo; si todavía no, se dibuja uno con las iniciales sobre el color de
     * acento, para que la pestaña lleve la marca desde el primer día en vez
     * del icono de fábrica del framework.
     */
    public static function icono(iterable $ajustes = []): string
    {
        $ajustes = is_array($ajustes) ? $ajustes : iterator_to_array($ajustes);

        if (! empty($ajustes['logo'])) {
            return asset($ajustes['logo']);
        }

        $marca = self::marca($ajustes);
        $letras = htmlspecialchars(
            self::monograma(self::nombre($ajustes)), ENT_QUOTES | ENT_XML1, 'UTF-8'
        );

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" rx="14" fill="'.$marca['acento'].'"/>'
            .'<text x="32" y="34" text-anchor="middle" dominant-baseline="central"'
            .' font-family="system-ui,-apple-system,sans-serif" font-size="30" font-weight="700"'
            .' fill="'.self::contraste($marca['acento']).'">'.$letras.'</text></svg>';

        return 'data:image/svg+xml,'.rawurlencode($svg);
    }

    /**
     * Bloque de variables CSS con toda la identidad. Lo comparten el menú
     * público y el login para que se vean como el mismo negocio.
     */
    public static function variables(iterable $ajustes = []): string
    {
        $ajustes = is_array($ajustes) ? $ajustes : iterator_to_array($ajustes);
        $marca = self::marca($ajustes);
        $fuente = self::fuente($ajustes['tipografia'] ?? null);
        $forma = self::forma($ajustes['forma'] ?? null);

        $vars = [
            '--marca'          => $marca['principal'],
            '--acento'         => $marca['acento'],
            '--realce'         => $marca['realce'],
            '--base'           => $marca['fondo'],
            '--marca-txt'      => self::contraste($marca['principal']),
            '--acento-txt'     => self::contraste($marca['acento']),
            '--realce-txt'     => self::contraste($marca['realce']),
            '--r'              => $forma['r'],
            '--r-chico'        => $forma['chico'],
            '--r-pill'         => $forma['pill'],
            '--f-titulo'       => $fuente['titulo'].',Georgia,system-ui,sans-serif',
            '--f-texto'        => $fuente['texto'].',system-ui,-apple-system,sans-serif',
            '--titulo-italica' => $fuente['italica'],
            '--titulo-peso'    => $fuente['peso'],
            '--titulo-track'   => $fuente['track'],
        ];

        $lineas = [];
        foreach ($vars as $clave => $valor) {
            $lineas[] = "  {$clave}:{$valor};";
        }

        return ":root{\n".implode("\n", $lineas)."\n}";
    }
}
