@php
    use App\Support\Tema;
    use App\Support\Whatsapp;

    $nombre = Tema::nombre($ajustes);
    $waMsg = $ajustes['wa_msg'] ?? "¡Hola {$nombre}! Quiero hacer un pedido:";
    $waNumero = Whatsapp::numero($ajustes['whatsapp'] ?? null, $ajustes['wa_lada'] ?? null);
    // Sin un número utilizable no se pinta el botón de pedidos: más vale que no
    // esté a que lleve a un error de WhatsApp.
    $waOk = Whatsapp::valido($ajustes['whatsapp'] ?? null, $ajustes['wa_lada'] ?? null);

    // Identidad visual: colores, tipografía, redondeo y modo claro/oscuro. Sale
    // todo de los ajustes, así que la plantilla no sabe de qué negocio es.
    $tema = Tema::tema($ajustes['tema'] ?? null);
    $mono = Tema::monograma($nombre);

    // La marca de agua de las fotos que faltan lleva un tinte del acento, con
    // una variación estable por nombre: la rejilla respira sin salirse de marca.
    $tinte = fn (string $texto) => (6 + (crc32($texto) % 13)).'%';

    // El filtro «sin cafeína» solo tiene sentido si algo del menú lleva café.
    $hayCafe = $grupos->contains(
        fn ($g) => $g->categorias->contains(fn ($c) => $c->productos->contains('contiene_cafe', true))
    );
@endphp
<!DOCTYPE html>
<html lang="es" data-tema="{{ $tema }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php
    $descripcion = $ajustes['frase'] ?? 'Todo nuestro menú, siempre al día.';
    $portada = ! empty($ajustes['logo']) ? asset($ajustes['logo']) : null;
    $marca = Tema::marca($ajustes);
    $fuentes = Tema::urlFuentes($ajustes['tipografia'] ?? null);
@endphp
<title>{{ $nombre }} — Menú</title>
<meta name="description" content="{{ $descripcion }}">
<link rel="canonical" href="{{ url('/') }}">
{{-- La barra del navegador se pinta del mismo color que el fondo del menú --}}
@if ($tema === 'auto')
  <meta name="theme-color" media="(prefers-color-scheme: light)" content="{{ Tema::fondoVisible($ajustes, false) }}">
  <meta name="theme-color" media="(prefers-color-scheme: dark)" content="{{ Tema::fondoVisible($ajustes, true) }}">
@else
  <meta name="theme-color" content="{{ Tema::fondoVisible($ajustes, $tema === 'oscuro') }}">
@endif
@if ($portada)<link rel="icon" href="{{ $portada }}">@endif

{{-- Al compartir el enlace por WhatsApp o redes se ve la tarjeta del negocio --}}
<meta property="og:type" content="restaurant.menu">
<meta property="og:site_name" content="{{ $nombre }}">
<meta property="og:title" content="{{ $nombre }} — Menú">
<meta property="og:description" content="{{ $descripcion }}">
<meta property="og:url" content="{{ url('/') }}">
<meta property="og:locale" content="es_MX">
@if ($portada)<meta property="og:image" content="{{ $portada }}">@endif
<meta name="twitter:card" content="{{ $portada ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $nombre }} — Menú">
<meta name="twitter:description" content="{{ $descripcion }}">
@if ($portada)<meta name="twitter:image" content="{{ $portada }}">@endif

{{-- Las fuentes no bloquean el primer pintado: el texto sale de inmediato con
     la tipografía del sistema y se cambia cuando la web font llega. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="style" href="{{ $fuentes }}">
<link rel="stylesheet" href="{{ $fuentes }}" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="{{ $fuentes }}"></noscript>
@vite(['resources/css/public.css', 'resources/js/public.js'])

{{-- Identidad del negocio. El resto de la hoja de estilo se calcula a partir
     de estas variables: no hay un color escrito a mano en public.css. --}}
<style>{!! Tema::variables($ajustes) !!}</style>

{{-- Datos estructurados: permiten que el buscador muestre horario, dirección y
     teléfono junto al resultado, sin que nadie los mantenga a mano. --}}
@php
    $ld = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'CafeOrCoffeeShop',
        'name' => $nombre,
        'description' => $descripcion,
        'url' => url('/'),
        'image' => $portada,
        'hasMenu' => url('/'),
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $ajustes['direccion'] ?? null,
            'addressCountry' => 'MX',
        ]),
        'telephone' => $waOk ? '+'.$waNumero : null,
        'openingHours' => $schema,
    ]);
    // JSON_HEX_TAG evita que una dirección con "</script>" rompa la página.
    $ldFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
@endphp
<script type="application/ld+json">{!! json_encode($ld, $ldFlags) !!}</script>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  {{-- Taza: marca los productos con cafeína. Es el único icono con carga
       temática y responde a un dato real del producto, no a la decoración. --}}
  <symbol id="taza" viewBox="0 0 24 24" fill="none" stroke="currentColor"
          stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <path d="M4 8.5h13v4.8a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8.5Z"/>
    <path d="M17 10h1.4a2.4 2.4 0 0 1 0 4.8H17"/>
    <path d="M8.4 3.2c-.7 1-.7 1.8 0 2.8M12 3.2c-.7 1-.7 1.8 0 2.8"/>
  </symbol>
</svg>

<div class="filo" aria-hidden="true"></div>

<header class="hdr">
  <div class="hdr-in">
    <div class="marca">
      <div class="sello">
        @if ($portada)
          <img src="{{ $portada }}" alt="{{ $nombre }}">
        @else
          <span class="mono" aria-hidden="true">{{ $mono }}</span>
        @endif
      </div>
      <div class="marca-txt">
        <b>{{ $nombre }}</b>
        <span>Menú digital</span>
      </div>
    </div>
    <div class="abierto {{ $abierto ? '' : 'cerrado' }}" title="{{ $estado['detalle'] }}">
      <i class="punto"></i>
      <span>{{ $estado['etiqueta'] }}</span>
      @if ($estado['detalle'])<small>{{ $estado['detalle'] }}</small>@endif
    </div>
  </div>
</header>

<section class="hero">
  @if ($portada)
    <img class="hero-logo" src="{{ $portada }}" alt="{{ $nombre }}">
  @endif
  <h1 class="tit">{{ $nombre }}</h1>
  <div class="regla"></div>
  <p>{{ $ajustes['frase'] ?? 'Todo nuestro menú, siempre al día. Filtra por categoría, busca lo que se te antoje y pide por WhatsApp.' }}</p>
</section>

@if ($promos->isNotEmpty())
<section class="promos">
  <div class="rubro"><h2>Promociones</h2><div class="rl"></div></div>
  <div class="promo-fila">
    @foreach ($promos as $promo)
      @php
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
          <div class="ph" style="--tinte:{{ $tinte($promo->titulo) }}">
            <span class="ph-mono" aria-hidden="true">{{ $mono }}</span>
          </div>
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
      @if ($hayCafe)
        <button class="sincafe" id="btnCafe" aria-pressed="false">
          <svg><use href="#taza"/></svg> Sin cafeína
        </button>
      @endif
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
    <nav id="indice">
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
                  $opciones = $p->gruposOpcion
                      ->map(fn ($g) => $g->titulo . ': ' . $g->opciones->pluck('nombre')->join(' · '))
                      ->join(' — ');
                  $vs = $p->variantes;
                  $precioUnico = $vs->count() === 1 && $vs->first()->etiqueta === '';
                  $buscar = \Illuminate\Support\Str::lower(
                      $p->nombre . ' ' . $p->ingredientes . ' ' . $opciones . ' ' . $categoria->nombre
                  );
                  // Lo que necesita el pedido: precios por variante y opciones
                  // con su costo extra. Claves cortas para no inflar el HTML.
                  $paraPedido = ['id' => $p->id, 'n' => $p->nombre,
                      'v' => $vs->map(fn ($v) => [$v->etiqueta, (float) $v->precio])->all()];
                  if ($p->gruposOpcion->isNotEmpty()) {
                      $paraPedido['g'] = $p->gruposOpcion->map(fn ($g) => [
                          't' => $g->titulo, 'min' => (int) $g->min, 'max' => (int) $g->max,
                          'o' => $g->opciones->map(fn ($o) => [$o->nombre, (float) $o->precio_extra])->all(),
                      ])->all();
                  }
                @endphp
                <article class="card {{ $p->disponible ? '' : 'out' }}"
                         data-grupo="{{ $grupo->slug }}"
                         data-cafe="{{ $p->contiene_cafe ? 1 : 0 }}"
                         data-buscar="{{ $buscar }}">
                  @unless ($p->disponible)<span class="badge-out">Agotado</span>@endunless
                  @if ($p->foto_thumb)
                    <div class="ph con-foto"><img src="{{ asset($p->foto_thumb) }}" alt="{{ $p->nombre }}" loading="lazy"></div>
                  @else
                    <div class="ph" style="--tinte:{{ $tinte($p->nombre) }}">
                      <span class="ph-mono" aria-hidden="true">{{ $mono }}</span>
                    </div>
                  @endif
                  <div class="card-txt">
                    <div class="card-tit">
                      <h4>{{ $p->nombre }}</h4>
                      @if ($p->contiene_cafe)<span class="taza-i" title="Contiene café"><svg><use href="#taza"/></svg></span>@endif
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
                      @if ($waOk && $p->disponible)
                        <button class="add" data-p="{{ json_encode($paraPedido, JSON_UNESCAPED_UNICODE) }}"
                                aria-label="Agregar {{ $p->nombre }} al pedido">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path d="M12 5v14M5 12h14"/></svg>
                        </button>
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
      @if ($especiales->isNotEmpty())
        <ul class="festivos">
          @foreach ($especiales as $especial)
            <li>{{ $especial->fechaLarga() }} <span>{{ $especial->cerrado ? 'Cerrado · '.$especial->motivo : $especial->rango() }}</span></li>
          @endforeach
        </ul>
      @endif
    </div>
    @if (! empty($ajustes['direccion']) || ! empty($ajustes['maps']))
      <div>
        <h4>Dónde estamos</h4>
        <p>{!! nl2br(e($ajustes['direccion'] ?? '')) !!}
          @if (! empty($ajustes['maps']))<br><a href="{{ $ajustes['maps'] }}" target="_blank" rel="noopener">Ver en Google Maps</a>@endif
        </p>
      </div>
    @endif
    @if (! empty($ajustes['whatsapp']) || ! empty($ajustes['social']))
      <div>
        <h4>Contacto</h4>
        <p>
          @if (! empty($ajustes['whatsapp'])){{ $ajustes['whatsapp'] }}<br>@endif
          @if (! empty($ajustes['social'])){{ $ajustes['social'] }}@endif
        </p>
      </div>
    @endif
  </div>
  @if (! empty($ajustes['nota_pie']) || $hayCafe)
    <p class="nota">
      @if (! empty($ajustes['nota_pie'])){!! nl2br(e($ajustes['nota_pie'])) !!}@endif
      @if ($hayCafe)
        @if (! empty($ajustes['nota_pie']))<br>@endif
        <svg style="display:inline;width:12px;height:12px;vertical-align:-2px" aria-hidden="true"><use href="#taza"/></svg>
        Este símbolo indica que el producto contiene café.
      @endif
    </p>
  @endif
</footer>

@if ($waOk)
<button class="fab" id="fab" aria-label="Ver mi pedido">
  <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm0 18.15h-.01a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.19 8.19 0 0 1-1.26-4.38c0-4.54 3.7-8.23 8.25-8.23a8.2 8.2 0 0 1 8.24 8.24c0 4.54-3.7 8.23-8.24 8.23Zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.24-.64.8-.78.97-.15.16-.29.18-.53.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.13-.15.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.42-.56-.43h-.47c-.17 0-.43.06-.66.31-.23.25-.86.85-.86 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.14-1.18-.06-.11-.22-.17-.47-.29Z"/></svg>
  <span class="lbl">Pedir por WhatsApp</span>
  <span class="cuenta" id="fabCuenta" hidden>0</span>
</button>

{{-- Hoja para elegir variante y opciones antes de agregar --}}
<div class="velo" id="velo" hidden></div>
<div class="hoja" id="hoja" role="dialog" aria-modal="true" aria-labelledby="hojaTit" hidden>
  <div class="hoja-cab"><h3 id="hojaTit">Producto</h3>
    <button class="cerrar" id="hojaX" aria-label="Cerrar">×</button></div>
  <div class="hoja-cpo" id="hojaCpo"></div>
  <div class="hoja-pie">
    <div class="cant" role="group" aria-label="Cantidad">
      <button type="button" id="cantMenos" aria-label="Quitar uno">−</button>
      <b id="cantN">1</b>
      <button type="button" id="cantMas" aria-label="Agregar uno">+</button>
    </div>
    <button class="btn-wa" id="hojaAdd">Agregar · <span id="hojaTotal">$0</span></button>
  </div>
</div>

{{-- Resumen del pedido --}}
<aside class="pedido" id="pedido" role="dialog" aria-modal="true" aria-labelledby="pedidoTit" hidden>
  <div class="hoja-cab"><h3 id="pedidoTit">Mi pedido</h3>
    <button class="cerrar" id="pedidoX" aria-label="Cerrar">×</button></div>
  <div class="pedido-cpo" id="pedidoCpo"></div>
  <div class="pedido-pie">
    <div class="total"><span>Total estimado</span><b id="pedidoTotal">$0</b></div>
    <p class="nota-pedido">
      El pedido se envía por WhatsApp. Ahí confirman disponibilidad y el total final.
    </p>
    <a class="btn-wa" id="enviar" href="#" target="_blank" rel="noopener">Enviar por WhatsApp</a>
    <button class="vaciar" id="vaciar">Vaciar pedido</button>
  </div>
</aside>

<script>
  window.__MENU = {
    wa: @json($waNumero),
    saludo: @json($waMsg),
    negocio: @json($nombre),
  };
</script>
@endif

</body>
</html>
