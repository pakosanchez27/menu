<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrController extends Controller
{
    /**
     * Genera el QR del menú como SVG (vectorial = alta resolución para imprimir,
     * sin depender de imagick). Apunta SIEMPRE al dominio raíz: así se puede
     * rehacer el sitio entero sin reimprimir un solo letrero.
     */
    public function __invoke(Request $request)
    {
        $svg = QrCode::format('svg')->size(1000)->margin(2)->errorCorrection('M')->generate(url('/'));

        $headers = ['Content-Type' => 'image/svg+xml'];
        if ($request->boolean('descargar')) {
            $headers['Content-Disposition'] = 'attachment; filename="menu-qr.svg"';
        }

        return response($svg, 200, $headers);
    }
}
