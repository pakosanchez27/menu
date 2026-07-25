<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

class ProcesadorImagen
{
    /**
     * Proporción del banner de promociones (la tarjeta mide 268×120).
     */
    public const PROMO_ANCHO = 1200;

    public const PROMO_ALTO = 540;

    /**
     * Cuántos KB de imagen acepta de verdad este servidor.
     *
     * No sirve validar 8 MB si el php.ini corta en 2: PHP descarta el archivo
     * antes de que Laravel lo vea. Se toma el menor de los dos límites y se
     * deja margen para el resto del formulario (tokens, campos del encuadre).
     */
    public static function maximoKb(): int
    {
        $aKb = function (string $valor): int {
            $valor = trim($valor);
            if ($valor === '' || $valor === '0') {
                return PHP_INT_MAX;          // sin límite configurado
            }
            $numero = (int) $valor;
            return match (strtolower(substr($valor, -1))) {
                'g' => $numero * 1024 * 1024,
                'm' => $numero * 1024,
                'k' => $numero,
                default => (int) ($numero / 1024),   // venía en bytes
            };
        };

        $limite = min(
            $aKb((string) ini_get('upload_max_filesize')),
            $aKb((string) ini_get('post_max_size')) - 64,
            8192,                                     // tope propio: 8 MB
        );

        return max(256, $limite);
    }

    /**
     * Reglas de validación del encuadre que manda el panel.
     *
     * Llegan como fracciones de la imagen original (0 a 1) y no como píxeles:
     * así el recorte no depende del tamaño con que el navegador la mostró.
     */
    public static function reglasRecorte(): array
    {
        return [
            'recorte'   => ['nullable', 'array'],
            'recorte.x' => ['required_with:recorte', 'numeric', 'between:0,1'],
            'recorte.y' => ['required_with:recorte', 'numeric', 'between:0,1'],
            'recorte.w' => ['required_with:recorte', 'numeric', 'between:0.02,1'],
            'recorte.h' => ['required_with:recorte', 'numeric', 'between:0.02,1'],
        ];
    }

    /**
     * Procesa la foto de un producto: WebP de 800px de ancho y miniatura
     * cuadrada de 200px, ambos en public/uploads/{carpeta}.
     *
     * Se guarda en public/ (no en storage/app/public) para no depender de
     * storage:link, que puede fallar según el entorno de despliegue.
     *
     * @param  array{x:float,y:float,w:float,h:float}|null  $recorte  encuadre elegido en el panel
     * @return array{foto:string, thumb:string} rutas relativas a public/
     */
    public function guardar(UploadedFile $archivo, string $carpeta = 'productos', ?array $recorte = null): array
    {
        $nombre = uniqid().'.webp';
        $ruta = $this->carpeta($carpeta);

        // Imagen principal — 800px de ancho (sin agrandar si es más chica).
        $this->leer($archivo, $recorte)
            ->scaleDown(width: 800)
            ->toWebp(quality: 82)
            ->save("{$ruta}/{$nombre}");

        // Miniatura para la tabla del panel — 200px cuadrada, del mismo encuadre.
        $this->leer($archivo, $recorte)
            ->cover(200, 200)
            ->toWebp(quality: 78)
            ->save("{$ruta}/thumb_{$nombre}");

        return [
            'foto'  => "uploads/{$carpeta}/{$nombre}",
            'thumb' => "uploads/{$carpeta}/thumb_{$nombre}",
        ];
    }

    /**
     * Procesa un logo: WebP de 400px de ancho, conservando proporción y
     * transparencia. Devuelve la ruta relativa a public/.
     */
    public function guardarLogo(UploadedFile $archivo, string $carpeta = 'marca', ?array $recorte = null): string
    {
        $nombre = 'logo_'.uniqid().'.webp';
        $ruta = $this->carpeta($carpeta);

        $this->leer($archivo, $recorte)
            ->scaleDown(width: 400)
            ->toWebp(quality: 90)
            ->save("{$ruta}/{$nombre}");

        return "uploads/{$carpeta}/{$nombre}";
    }

    /**
     * Procesa la imagen de una promoción: banner con la misma proporción con
     * que se muestra en el menú, para que el encuadre del panel sea fiel.
     */
    public function guardarPromo(UploadedFile $archivo, ?array $recorte = null, string $carpeta = 'promos'): string
    {
        $nombre = 'promo_'.uniqid().'.webp';
        $ruta = $this->carpeta($carpeta);

        $this->leer($archivo, $recorte)
            ->cover(self::PROMO_ANCHO, self::PROMO_ALTO)
            ->toWebp(quality: 82)
            ->save("{$ruta}/{$nombre}");

        return "uploads/{$carpeta}/{$nombre}";
    }

    /**
     * Borra archivos por su ruta relativa a public/ (ignora nulos e inexistentes).
     * Evita dejar imágenes huérfanas al reemplazar o eliminar un producto.
     */
    public function borrar(?string ...$rutas): void
    {
        foreach ($rutas as $ruta) {
            if (! $ruta) {
                continue;
            }
            $absoluta = public_path($ruta);
            if (is_file($absoluta)) {
                @unlink($absoluta);
            }
        }
    }

    /**
     * Lee el archivo subido y le aplica el encuadre, si lo hay.
     *
     * Se llama una vez por cada salida (foto y miniatura) porque Intervention
     * modifica la imagen en sitio: reutilizar la instancia recortaría dos veces.
     */
    private function leer(UploadedFile $archivo, ?array $recorte): ImageInterface
    {
        $imagen = (new ImageManager(new Driver()))->read($archivo);

        if (! $recorte) {
            return $imagen;
        }

        $ancho = $imagen->width();
        $alto = $imagen->height();

        // Se limita a los bordes: el navegador manda fracciones y el redondeo
        // podría pedir un píxel de más, que Intervention rellenaría de blanco.
        $w = (int) round(min((float) $recorte['w'], 1) * $ancho);
        $h = (int) round(min((float) $recorte['h'], 1) * $alto);
        $x = (int) round(max((float) $recorte['x'], 0) * $ancho);
        $y = (int) round(max((float) $recorte['y'], 0) * $alto);

        $w = max(1, min($w, $ancho));
        $h = max(1, min($h, $alto));
        $x = min($x, $ancho - $w);
        $y = min($y, $alto - $h);

        return $imagen->crop($w, $h, $x, $y);
    }

    /** Crea la carpeta de destino si hace falta y devuelve su ruta absoluta. */
    private function carpeta(string $carpeta): string
    {
        $ruta = public_path("uploads/{$carpeta}");

        if (! is_dir($ruta)) {
            mkdir($ruta, 0755, true);
        }

        return $ruta;
    }
}
