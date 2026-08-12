{{-- Icono de la pestaña. Lo comparten el menú público, el panel y el acceso:
     el logotipo del negocio manda en los tres, y si todavía no hay logo se
     usa uno dibujado con sus iniciales (ver App\Support\Tema::icono). --}}
@php
    $icono = \App\Support\Tema::icono($ajustes ?? []);
    $hayLogo = ! empty(($ajustes ?? [])['logo']);
@endphp
<link rel="icon" href="{{ $icono }}"@if ($hayLogo) type="image/webp"@endif>
@if ($hayLogo)
  {{-- Al guardar el menú en la pantalla de inicio del teléfono --}}
  <link rel="apple-touch-icon" href="{{ $icono }}">
@endif
