@php
    $nombre = $ajustes['nombre'] ?? 'La tierra del café';
    $wa = preg_replace('/\D/', '', $ajustes['whatsapp'] ?? '5215500000000');
    $waMsg = rawurlencode($ajustes['wa_msg'] ?? "¡Hola {$nombre}! Quiero hacer un pedido:");
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $nombre }} — Menú</title>
<meta name="description" content="{{ $ajustes['frase'] ?? 'Todo nuestro menú, siempre al día.' }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,700;1,500;1,700&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
@vite(['resources/css/public.css', 'resources/js/public.js'])
{{-- Colores de la marca desde la base de datos --}}
<style>
  :root{
    --cafe:   {{ $ajustes['color_principal'] ?? '#3B2416' }};
    --naranja:{{ $ajustes['color_acento']    ?? '#E08A3C' }};
    --ingr:   {{ $ajustes['color_ingr']      ?? '#D9542B' }};
    --marmol: {{ $ajustes['color_fondo']     ?? '#F7F4F1' }};
  }
</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="bean" viewBox="0 0 24 24">
    <g transform="rotate(-32 12 12)">
      <ellipse cx="12" cy="12" rx="6.4" ry="9.6" fill="currentColor"/>
      <path d="M12 3.2 C 9.6 7, 14.4 10.5, 12 14 C 9.6 17.5, 14.4 18, 12 20.8"
            stroke="#F7F4F1" stroke-width="1.5" fill="none" stroke-linecap="round"/>
    </g>
  </symbol>
</svg>

<div class="cenefa" id="cenefa1" aria-hidden="true"></div>

<header class="hdr">
  <div class="hdr-in">
    <div class="marca">
      <div class="sello">
        @if (!empty($ajustes['logo']))
          <img src="{{ asset($ajustes['logo']) }}" alt="{{ $nombre }}" style="width:100%;height:100%;object-fit:cover">
        @else
          <svg><use href="#bean"/></svg>
        @endif
      </div>
      <div class="marca-txt">
        <b>{{ $nombre }}</b>
        <span>Menú digital</span>
      </div>
    </div>
    <div class="abierto {{ $abierto ? '' : 'cerrado' }}">
      <i class="punto"></i> {{ $abierto ? 'Abierto ahora' : 'Cerrado ahora' }}
    </div>
  </div>
</header>

<section class="hero">
  <h1>{{ $nombre }}</h1>
  <div class="regla"></div>
  <p>{{ $ajustes['frase'] ?? 'Todo nuestro menú, siempre al día. Filtra por categoría, busca lo que se te antoje y pide por WhatsApp.' }}</p>
</section>

@if ($promos->isNotEmpty())
<section class="promos">
  <div class="rubro"><h2>Promociones</h2><div class="rl"></div></div>
  <div class="promo-fila">
    @foreach ($promos as $promo)
      @php
        $tono = 24 + (crc32($promo->titulo) % 26);
        $lum = 86 + (crc32($promo->titulo) % 5);
        if ($promo->fija) {
            $vig = 'Siempre disponible';
        } else {
            $ini = optional($promo->inicia)->locale('es')->isoFormat('D [de] MMMM');
            $fin = optional($promo->termina)->locale('es')->isoFormat('D [de] MMMM');
            $vig = trim("Del {$ini} al {$fin}");
        }
      @endphp
      <article class="promo">
        @if ($promo->imagen)
          <div class="ph con-foto"><img src="{{ asset($promo->imagen) }}" alt="{{ $promo->titulo }}"></div>
        @else
          <div class="ph" style="background:hsl({{ $tono }} 32% {{ $lum }}%)"><svg class="ph-bean"><use href="#bean"/></svg></div>
        @endif
        <div class="promo-txt">
          <span class="etq {{ $promo->fija ? 'etq-fija' : 'etq-temp' }}">{{ $promo->fija ? 'Promoción fija' : 'Temporada' }}</span>
          <h3>{{ $promo->titulo }}</h3>
          @if ($promo->descripcion)<p>{{ $promo->descripcion }}</p>@endif
          <p class="vigencia">{{ $vig }}</p>
        </div>
      </article>
    @endforeach
  </div>
</section>
@endif

<div class="barra">
  <div class="barra-in">
    <div class="busca-fila">
      <label class="busca">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="search" id="q" placeholder="Buscar en el menú…" aria-label="Buscar en el menú">
      </label>
      <button class="sincafe" id="btnCafe" aria-pressed="false">
        <svg><use href="#bean"/></svg> Sin cafeína
      </button>
    </div>
    <div class="chips" id="chips">
      <button class="chip on" data-f="todo">Todo</button>
      @foreach ($grupos as $grupo)
        <button class="chip" data-f="{{ $grupo->slug }}">{{ $grupo->nombre }}</button>
      @endforeach
    </div>
  </div>
</div>

<main class="wrap">
  <aside class="side">
    <h4>Categorías</h4>
    <nav>
      @foreach ($grupos as $grupo)
        <a href="#g-{{ $grupo->slug }}">{{ $grupo->nombre }}</a>
      @endforeach
    </nav>
  </aside>

  <div id="menu">
    @foreach ($grupos as $grupo)
      <section class="grupo" id="g-{{ $grupo->slug }}">
        <h2 class="grupo-tit">{{ $grupo->nombre }}</h2>
        @if ($grupo->subtitulo)<p class="grupo-sub">{{ $grupo->subtitulo }}</p>@endif

        @foreach ($grupo->categorias as $categoria)
          @continue($categoria->productos->isEmpty())
          <section class="sub">
            <div class="sub-tit"><h3>{{ $categoria->nombre }}</h3><div class="rl"></div></div>
            <div class="rejilla">
              @foreach ($categoria->productos as $p)
                @php
                  $tono = 24 + (crc32($p->nombre) % 26);
                  $lum = 86 + (crc32($p->nombre) % 5);
                  $opciones = $p->gruposOpcion
                      ->map(fn ($g) => $g->titulo . ': ' . $g->opciones->pluck('nombre')->join(' · '))
                      ->join(' — ');
                  $vs = $p->variantes;
                  $precioUnico = $vs->count() === 1 && $vs->first()->etiqueta === '';
                  $buscar = \Illuminate\Support\Str::lower(
                      $p->nombre . ' ' . $p->ingredientes . ' ' . $opciones . ' ' . $categoria->nombre
                  );
                @endphp
                <article class="card {{ $p->disponible ? '' : 'out' }}"
                         data-grupo="{{ $grupo->slug }}"
                         data-cafe="{{ $p->contiene_cafe ? 1 : 0 }}"
                         data-buscar="{{ $buscar }}">
                  @unless ($p->disponible)<span class="badge-out">Agotado</span>@endunless
                  @if ($p->foto_thumb)
                    <div class="ph con-foto"><img src="{{ asset($p->foto_thumb) }}" alt="{{ $p->nombre }}" loading="lazy"></div>
                  @else
                    <div class="ph" style="background:hsl({{ $tono }} 32% {{ $lum }}%)"><svg class="ph-bean"><use href="#bean"/></svg></div>
                  @endif
                  <div class="card-txt">
                    <div class="card-tit">
                      <h4>{{ $p->nombre }}</h4>
                      @if ($p->contiene_cafe)<span class="bean-i" title="Contiene café"><svg><use href="#bean"/></svg></span>@endif
                    </div>
                    @if ($p->ingredientes)<p class="ingr">{{ $p->ingredientes }}</p>@endif
                    @if ($opciones)<p class="opciones">{{ $opciones }}</p>@endif
                    <div class="precios">
                      @if ($precioUnico)
                        <span class="pz solo"><b>${{ number_format($vs->first()->precio, 0) }}</b></span>
                      @else
                        @foreach ($vs as $v)
                          <span class="pz"><small>{{ $v->etiqueta }}</small><b>${{ number_format($v->precio, 0) }}</b></span>
                        @endforeach
                      @endif
                    </div>
                  </div>
                </article>
              @endforeach
            </div>
          </section>
        @endforeach
      </section>
    @endforeach

    <div class="vacio" id="vacio" hidden>
      <b>Sin resultados</b>
      Prueba con otra palabra o quita los filtros.
    </div>
  </div>
</main>

<footer class="info">
  <div class="info-in">
    <div>
      <h4>Horarios</h4>
      <ul>
        @foreach ($horarios as [$dia, $rango])
          <li>{{ $dia }} <span>{{ $rango }}</span></li>
        @endforeach
      </ul>
    </div>
    <div>
      <h4>Dónde estamos</h4>
      <p>{!! nl2br(e($ajustes['direccion'] ?? "Av. Ejemplo 123, Col. Centro\nCd. Nezahualcóyotl, Edo. Méx.")) !!}
        @if (!empty($ajustes['maps']))<br><a href="{{ $ajustes['maps'] }}" style="color:var(--naranja-osc)" target="_blank" rel="noopener">Ver en Google Maps</a>@endif
      </p>
    </div>
    <div>
      <h4>Contacto</h4>
      <p>{{ $ajustes['whatsapp'] ?? '55 0000 0000' }}<br>{{ $ajustes['social'] ?? '@latierradelcafe' }}<br>Pedidos para llevar y en sucursal</p>
    </div>
  </div>
  <p class="nota">
    Los alimentos salados se preparan con aceite de oliva, albahaca, orégano y/o mayonesa según el caso.
    Repostería y algunos productos sujetos a disponibilidad.<br>
    <svg style="display:inline;width:11px;height:11px;vertical-align:-1px;color:var(--cafe-2)"><use href="#bean"/></svg>
    Este símbolo indica que la bebida contiene café.
  </p>
</footer>

<a class="fab" href="https://wa.me/{{ $wa }}?text={{ $waMsg }}" target="_blank" rel="noopener">
  <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm0 18.15h-.01a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.19 8.19 0 0 1-1.26-4.38c0-4.54 3.7-8.23 8.25-8.23a8.2 8.2 0 0 1 8.24 8.24c0 4.54-3.7 8.23-8.24 8.23Zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.24-.64.8-.78.97-.15.16-.29.18-.53.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.13-.15.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.42-.56-.43h-.47c-.17 0-.43.06-.66.31-.23.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.14-1.18-.06-.11-.22-.17-.47-.29Z"/></svg>
  <span class="lbl">Pedir por WhatsApp</span>
</a>

</body>
</html>
