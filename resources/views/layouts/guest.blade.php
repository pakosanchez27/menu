@php
    use App\Support\Tema;

    $a = \App\Models\Ajuste::pluck('valor', 'clave');
    $nombre = Tema::nombre($a);
    $marca = Tema::marca($a);
@endphp
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $nombre }} — Acceso</title>
        @include('partials.icono', ['ajustes' => $a])

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="{{ Tema::urlFuentes($a['tipografia'] ?? null) }}" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{-- El acceso se ve como el negocio: mismas variables que el menú público --}}
        <style>
            {!! Tema::variables($a) !!}
            body{ font-family:var(--f-texto); }
            .marca-nombre{ font-family:var(--f-titulo); font-style:var(--titulo-italica);
                font-weight:var(--titulo-peso); letter-spacing:var(--titulo-track); }
            .marca-sello{ width:74px;height:74px;margin:0 auto;border-radius:var(--r-pill);
                display:grid;place-items:center;background:var(--acento);
                color:var(--acento-txt);font-family:var(--f-titulo);
                font-weight:var(--titulo-peso);font-size:28px;overflow:hidden; }
            /* Botón "Log in" de Breeze en color de marca */
            button[type=submit]{ background-color:var(--acento) !important;
                border-color:var(--acento) !important; color:var(--acento-txt) !important; }
            button[type=submit]:hover{ filter:brightness(.94); }
        </style>
    </head>
    <body class="antialiased" style="color:var(--marca)">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0" style="background:var(--base)">
            <a href="/" style="text-align:center;text-decoration:none;display:block">
                @if (!empty($a['logo']))
                    <img src="{{ asset($a['logo']) }}" alt="{{ $nombre }}" style="max-height:96px;margin:0 auto;display:block">
                @else
                    <div class="marca-sello">{{ Tema::monograma($nombre) }}</div>
                @endif
                <b class="marca-nombre" style="display:block;margin-top:12px;font-size:23px;color:var(--marca)">{{ $nombre }}</b>
                <span style="font-size:11px;letter-spacing:.16em;text-transform:uppercase;opacity:.6">Panel de administración</span>
            </a>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
