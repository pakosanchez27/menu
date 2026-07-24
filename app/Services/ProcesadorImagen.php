<?php

namespace App\Services;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ProcesadorImagen
{
    /**
     * Procesa una imagen subida: genera un WebP de 800px de ancho y una
     * miniatura cuadrada de 200px, ambos en public/uploads/{carpeta}.
     *
     * Se guarda en public/ (no en storage/app/public) para no depender de
     * storage:link, que puede fallar según el entorno de despliegue.
     *
     * @return array{foto:string, thumb:string} rutas relativas a public/
     */
    public function guardar(\Illuminate\Http\UploadedFile $archivo, string $carpeta = 'productos'): array
    {
        $manager = new ImageManager(new Driver());
        $nombre  = uniqid() . '.webp';
        $ruta    = public_path("uploads/{$carpeta}");

        if (! is_dir($ruta)) {
            mkdir($ruta, 0755, true);
        }

        // Imagen principal — 800px de ancho (sin agrandar si es más chica).
        $manager->read($archivo)
            ->scaleDown(width: 800)
            ->toWebp(quality: 82)
            ->save("{$ruta}/{$nombre}");

        // Miniatura para la tabla del panel — 200px cuadrada.
        $manager->read($archivo)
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
    public function guardarLogo(\Illuminate\Http\UploadedFile $archivo, string $carpeta = 'marca'): string
    {
        $manager = new ImageManager(new Driver());
        $nombre  = 'logo_' . uniqid() . '.webp';
        $ruta    = public_path("uploads/{$carpeta}");

        if (! is_dir($ruta)) {
            mkdir($ruta, 0755, true);
        }

        $manager->read($archivo)
            ->scaleDown(width: 400)
            ->toWebp(quality: 90)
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
}
