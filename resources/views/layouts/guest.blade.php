@php
    $a = \App\Models\Ajuste::pluck('valor', 'clave');
    $nombre = $a['nombre'] ?? 'La tierra del café';
@endphp
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $nombre }} — Acceso</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@1,700&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root{
                --cafe:   {{ $a['color_principal'] ?? '#3B2416' }};
                --naranja:{{ $a['color_acento']    ?? '#E08A3C' }};
                --marmol: {{ $a['color_fondo']     ?? '#F7F4F1' }};
            }
            body{ font-family:'Jost',system-ui,sans-serif; }
            .marca-nombre{ font-family:'Playfair Display',serif; font-style:italic; }
            /* Botón "Log in" de Breeze en color de marca */
            button[type=submit]{ background-color:var(--naranja) !important; border-color:var(--naranja) !important; }
            button[type=submit]:hover{ filter:brightness(.94); }
        </style>
    </head>
    <body class="antialiased" style="color:var(--cafe)">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0" style="background:var(--marmol)">
            <a href="/" style="text-align:center;text-decoration:none;display:block">
                @if (!empty($a['logo']))
                    <img src="{{ asset($a['logo']) }}" alt="{{ $nombre }}" style="max-height:96px;margin:0 auto;display:block">
                @else
                    <div style="width:74px;height:74px;border-radius:50%;border:2px solid var(--naranja);display:grid;place-items:center;background:#fff;margin:0 auto">
                        <svg viewBox="0 0 24 24" style="width:38px;height:38px;color:var(--cafe)">
                            <g transform="rotate(-32 12 12)">
                                <ellipse cx="12" cy="12" rx="6.4" ry="9.6" fill="currentColor"/>
                                <path d="M12 3.2 C 9.6 7, 14.4 10.5, 12 14 C 9.6 17.5, 14.4 18, 12 20.8"
                                      stroke="var(--marmol)" stroke-width="1.5" fill="none" stroke-linecap="round"/>
                            </g>
                        </svg>
                    </div>
                @endif
                <b class="marca-nombre" style="display:block;margin-top:12px;font-size:23px;color:var(--cafe)">{{ $nombre }}</b>
                <span style="font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:#94806F">Panel de administración</span>
            </a>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
