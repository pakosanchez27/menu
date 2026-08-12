@php
    use App\Support\Tema;

    $nombreNegocio = Tema::nombre($ajustes);
    $monograma = Tema::monograma($nombreNegocio);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Panel · {{ $nombreNegocio }}</title>
@include('partials.icono')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@1,700&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
{{-- Un grosor de cada tipografía disponible: solo para la vista previa de la
     identidad visual, donde se cambia de estilo sin recargar la página. --}}
<link href="{{ Tema::urlFuentesPanel() }}" rel="stylesheet" media="print" onload="this.media='all'">
@vite(['resources/css/panel.css', 'resources/js/panel.js'])
{{-- La marca del negocio también manda aquí: el panel toma los mismos colores
     que el menú público, y de ellos salen sus grises, bordes y superficies. --}}
<style>{!! Tema::variables($ajustes) !!}</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-prod" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
    <path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/></symbol>
  <symbol id="i-promo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
    <path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0l-7.2-7.2A2 2 0 0 1 3 12V4a1 1 0 0 1 1-1h8a2 2 0 0 1 1.4.6l7.2 7.2a2 2 0 0 1 0 2.6Z"/>
    <circle cx="7.5" cy="7.5" r="1.3" fill="currentColor" stroke="none"/></symbol>
  <symbol id="i-info" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
    <circle cx="12" cy="12" r="9"/><path d="M12 16v-5M12 8h.01"/></symbol>
  <symbol id="i-cat" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
    <path d="M4 6h16M4 12h16M4 18h10"/></symbol>
  <symbol id="i-ojo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
    <path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12Z"/>
    <circle cx="12" cy="12" r="2.6"/></symbol>
  <symbol id="i-lupa" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
    <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></symbol>
  <symbol id="i-lapiz" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
    <path d="M4 20h4L19.5 8.5a2.1 2.1 0 0 0-3-3L5 17v3Z"/></symbol>
  <symbol id="i-bote" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
    <path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13"/></symbol>
  <symbol id="i-mas" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
    <path d="M12 5v14M5 12h14"/></symbol>
  <symbol id="i-x" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
    <path d="M6 6l12 12M18 6 6 18"/></symbol>
  <symbol id="i-menu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
    <path d="M4 7h16M4 12h16M4 17h16"/></symbol>
  <symbol id="i-ok" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
    <path d="m4 12.5 5 5L20 6.5"/></symbol>
  <symbol id="i-subir" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
    <path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></symbol>
  <symbol id="i-salir" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
    <path d="M15 4h3a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-3M10 8l-4 4 4 4M6 12h11"/></symbol>
  {{-- Taza: marca los productos con cafeína, igual que en el menú público --}}
  <symbol id="i-taza" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
          stroke-linecap="round" stroke-linejoin="round">
    <path d="M4 8.5h13v4.8a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V8.5Z"/>
    <path d="M17 10h1.4a2.4 2.4 0 0 1 0 4.8H17"/>
    <path d="M8.4 3.2c-.7 1-.7 1.8 0 2.8M12 3.2c-.7 1-.7 1.8 0 2.8"/></symbol>
  {{-- Hueco de una foto que todavía no existe --}}
  <symbol id="i-foto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
    <rect x="3" y="5" width="18" height="14" rx="2.5"/>
    <circle cx="8.5" cy="10" r="1.5"/><path d="m4 17 4.5-4.5L13 17l3-2.5 4 3.5"/></symbol>
</svg>

<!-- ===================== SIDEBAR ===================== -->
{{-- Fondo oscuro tras la barra abierta en móvil: tocarlo la cierra --}}
<div class="sb-velo" id="sbVelo"></div>
<aside class="sb" id="sb">
  <div class="sb-marca">
    <div class="sb-sello">
      @if (!empty($ajustes['logo']))
        <img src="{{ asset($ajustes['logo']) }}" alt="">
      @else
        <b>{{ $monograma }}</b>
      @endif
    </div>
    <div class="sb-marca-txt">
      <b>{{ $nombreNegocio }}</b>
      <span>Panel</span>
    </div>
    {{-- Solo en móvil: ahí la barra tapa el botón que la abrió --}}
    <button class="sb-x" id="sbCerrar" aria-label="Cerrar menú"><svg><use href="#i-x"/></svg></button>
  </div>
  <nav class="sb-nav">
    <h5>Menú</h5>
    <button class="sb-b on" data-v="prod"><svg><use href="#i-prod"/></svg> Productos <span class="cnt" id="cntProd">0</span></button>
    <button class="sb-b" data-v="cat"><svg><use href="#i-cat"/></svg> Categorías <span class="cnt">{{ $cntCategorias }}</span></button>
    <button class="sb-b" data-v="promo"><svg><use href="#i-promo"/></svg> Promociones <span class="cnt" id="cntPromo">{{ $cntPromos }}</span></button>
    <h5>Cafetería</h5>
    <button class="sb-b" data-v="info"><svg><use href="#i-info"/></svg> Información</button>
    <a class="sb-b" href="{{ url('/') }}" target="_blank" style="text-decoration:none">
      <svg><use href="#i-ojo"/></svg> Ver menú público</a>
  </nav>
  <div class="sb-pie">
    {{-- El pie identifica al negocio, no a la cuenta: el nombre del usuario es
         un dato interno y solía traer escrita la marca de otra cafetería. --}}
    <div class="avatar">
      @if (!empty($ajustes['logo']))
        <img src="{{ asset($ajustes['logo']) }}" alt="">
      @else
        {{ $monograma }}
      @endif
    </div>
    <div class="sb-pie-txt">
      <div>{{ $nombreNegocio }}</div>
      <small>Sesión iniciada</small>
    </div>
    <form method="POST" action="{{ route('logout') }}" style="margin-left:auto">
      @csrf
      <button class="sb-salir" type="submit" aria-label="Cerrar sesión"><svg><use href="#i-salir"/></svg></button>
    </form>
  </div>
</aside>

<div class="main">
  <!-- ===================== TOP ===================== -->
  <header class="top">
    <button class="hamb" id="hamb" aria-label="Abrir menú" aria-controls="sb" aria-expanded="false">
      <svg><use href="#i-menu"/></svg></button>
    <div>
      <h1 id="tTit">Productos</h1>
      <p id="tSub">Administra tu catálogo completo</p>
    </div>
    <div class="top-acc" id="tAcc"></div>
  </header>

  <div class="cuerpo">

    <!-- ============ PRODUCTOS ============ -->
    <section class="vista on" id="v-prod">
      <div class="kpis">
        <div class="kpi"><span>Productos</span><b id="k1">0</b><small>en el catálogo</small></div>
        <div class="kpi"><span>Disponibles</span><b id="k2">0</b><small>visibles en el menú</small></div>
        <div class="kpi alerta"><span>Agotados</span><b id="k3">0</b><small>marcados hoy</small></div>
        <div class="kpi"><span>Con café</span><b id="k4">0</b><small>llevan el granito</small></div>
      </div>

      <div class="tools">
        <label class="busca">
          <svg><use href="#i-lupa"/></svg>
          <input type="search" id="q" placeholder="Buscar por nombre o ingrediente…" aria-label="Buscar productos">
        </label>
        <select class="sel" id="fCat" aria-label="Filtrar por categoría"></select>
        <select class="sel" id="fEst" aria-label="Filtrar por estado">
          <option value="todo">Todos los estados</option>
          <option value="disp">Solo disponibles</option>
          <option value="out">Solo agotados</option>
        </select>
      </div>

      <div class="bulk" id="bulk">
        <b id="bulkN">0 seleccionados</b>
        <span class="sp"></span>
        <button class="btn" data-bulk="out">Marcar agotado</button>
        <button class="btn" data-bulk="disp">Marcar disponible</button>
        <button class="btn btn-x" data-bulk="del"><svg><use href="#i-bote"/></svg> Eliminar</button>
      </div>

      <div class="tabla-caja">
        <table>
          <thead>
            <tr>
              <th class="col-chk"><input type="checkbox" class="chk" id="chkAll" aria-label="Seleccionar todo"></th>
              <th>Producto</th>
              <th>Categoría</th>
              <th>Precio</th>
              <th>Café</th>
              <th>Disponible</th>
              <th class="col-acc">Acciones</th>
            </tr>
          </thead>
          <tbody id="tb"></tbody>
        </table>
      </div>
    </section>

    <!-- ============ CATEGORÍAS ============ -->
    <section class="vista" id="v-cat">
      <div class="panel" style="max-width:760px">
        <h2>Grupos y secciones del menú</h2>
        <p style="font-size:13px;color:var(--tenue);line-height:1.7;margin-bottom:18px">
          Los <b>grupos</b> son los filtros grandes del menú (Café, Fríos, Salados…) y dentro
          de cada uno van las <b>secciones</b>. Haz clic en cualquier nombre para cambiarlo,
          arrastra una sección para moverla de lugar o de grupo, y usa los interruptores para
          ocultar del menú lo que no quieras mostrar hoy (los productos se conservan).
        </p>
        <div id="listaCat"></div>
      </div>
    </section>

    <!-- ============ PROMOCIONES ============ -->
    <section class="vista" id="v-promo">
      <div class="promo-grid" id="promoGrid"></div>
    </section>

    <!-- ============ INFORMACIÓN ============ -->
    <section class="vista" id="v-info">
      <div class="paneles">
        <div class="panel">
          <h2>Datos del negocio</h2>
          <div class="campo"><label>Nombre</label>
            <input id="a-nombre" value="{{ $ajustes['nombre'] ?? '' }}" placeholder="Nombre de tu cafetería">
            <p class="ayuda">Encabeza el menú y sale en el buscador y al compartir el enlace.</p></div>
          <div class="campo"><label>Frase corta</label>
            <input id="a-frase" value="{{ $ajustes['frase'] ?? '' }}" placeholder="Todo nuestro menú, siempre al día">
            <p class="ayuda">Se muestra debajo del nombre en el menú.</p></div>
          <div class="campo"><label>Dirección</label>
            <textarea id="a-direccion" placeholder="Calle y número, colonia, ciudad">{{ $ajustes['direccion'] ?? '' }}</textarea></div>
          <div class="campo"><label>Link de Google Maps</label><input id="a-maps" value="{{ $ajustes['maps'] ?? '' }}" placeholder="https://maps.app.goo.gl/…"></div>
          <div class="campo"><label>Nota al pie del menú</label>
            <textarea id="a-nota_pie" placeholder="Ej. Precios en pesos. Repostería sujeta a disponibilidad.">{{ $ajustes['nota_pie'] ?? '' }}</textarea>
            <p class="ayuda">Letra chica al final del menú: alérgenos, disponibilidad, propina…
              Si lo dejas vacío no aparece nada.</p></div>
        </div>

        <div class="panel">
          <h2>Contacto y WhatsApp</h2>
          <div class="campo"><label>WhatsApp de pedidos</label>
            <div class="wa-fila">
              <input id="a-wa_lada" value="{{ $ajustes['wa_lada'] ?? \App\Support\Whatsapp::LADA }}"
                inputmode="numeric" maxlength="4" aria-label="Lada de país">
              <input id="a-whatsapp" value="{{ $ajustes['whatsapp'] ?? '' }}"
                inputmode="tel" placeholder="55 1234 5678" aria-label="Número de WhatsApp">
            </div>
            <p class="ayuda">
              Este número recibe los pedidos del botón verde. Escribe los 10 dígitos sin la
              lada del país: esa va en el recuadro de la izquierda (52 para México).
            </p>
            <p class="wa-previa" id="waPrevia"></p></div>
          <div class="campo"><label>Mensaje pre-llenado</label>
            <textarea id="a-wa_msg" placeholder="¡Hola! Quiero hacer un pedido:">{{ $ajustes['wa_msg'] ?? '' }}</textarea>
            <p class="ayuda">Es lo que aparece escrito cuando el cliente abre WhatsApp.</p></div>
          <div class="campo"><label>Instagram / Facebook</label>
            <input id="a-social" value="{{ $ajustes['social'] ?? '' }}" placeholder="@tucafeteria"></div>
        </div>

        <div class="panel">
          <h2>Horarios</h2>
          <div id="horarios"></div>
          <p class="ayuda" style="margin-top:12px">
            El menú muestra “Abierto ahora” automáticamente según estos horarios.
            Apaga el interruptor de un día para marcarlo como descanso.
            Si cierras después de medianoche (por ejemplo 18:00 → 02:00), también lo entiende.</p>
          <div class="resumen-h" id="resumenH">
            @foreach ($resumenDias as [$dia, $rango])
              <div><span>{{ $dia }}</span><b>{{ $rango }}</b></div>
            @endforeach
          </div>
        </div>

        <div class="panel">
          <h2>Días festivos y horarios especiales</h2>
          <p class="ayuda" style="margin-bottom:14px">
            Una fecha concreta manda sobre el horario de la semana: úsalo para festivos,
            vacaciones, posadas o un día que abras distinto.
          </p>
          <div id="especiales"></div>

          <div class="esp-alta">
            <div class="dos">
              <div class="campo" style="margin:0"><label>Fecha</label>
                <input id="esp-fecha" type="date"></div>
              <div class="campo" style="margin:0"><label>Motivo</label>
                <input id="esp-motivo" placeholder="Ej. Navidad" maxlength="120"></div>
            </div>
            <div class="fila-sw" style="margin-top:10px">
              <div><b>Cerrado todo el día</b><small>Apágalo si ese día abres con otro horario</small></div>
              <label class="sw"><input id="esp-cerrado" type="checkbox" checked><span class="pista"></span></label>
            </div>
            <div class="dos" id="esp-horas" hidden style="margin-top:10px">
              <div class="campo" style="margin:0"><label>Abre</label><input id="esp-abre" type="time" value="09:00"></div>
              <div class="campo" style="margin:0"><label>Cierra</label><input id="esp-cierra" type="time" value="15:00"></div>
            </div>
            <button class="btn btn-1" id="esp-add" style="margin-top:12px;width:100%;justify-content:center">
              <svg><use href="#i-mas"/></svg> Agregar día especial</button>
          </div>
        </div>

        @php
          $marca = Tema::marca($ajustes);
          $fuenteSel = Tema::fuente($ajustes['tipografia'] ?? null);
          $formaSel = Tema::forma($ajustes['forma'] ?? null);
        @endphp
        <div class="panel">
          <h2>Identidad visual</h2>
          <p class="ayuda" style="margin-bottom:16px">
            El menú público es una plantilla en blanco: aquí decides de qué color es,
            con qué letra se lee y qué tan redondeado se ve. Los cambios se aplican en
            cuanto guardas, sin tocar código.
          </p>

          <div class="campo"><label>Logotipo</label>
            <input type="file" id="a-logo-input" accept="image/jpeg,image/png,image/webp" hidden>
            <div class="suelta" id="a-logo-zona">
              @if (!empty($ajustes['logo']))
                <img src="{{ asset($ajustes['logo']) }}" alt="Logo actual" style="max-height:90px;margin:0 auto 8px;display:block">
                Haz clic para cambiar el logo
              @else
                <svg><use href="#i-subir"/></svg>
                Arrastra el logo aquí o haz clic para elegirlo
              @endif
              <br><small style="font-size:11.5px">PNG con fondo transparente, mínimo 400×400.
                Mientras no haya logo, el menú usa las iniciales del negocio.</small>
            </div>
          </div>

          <div class="campo"><label>Combinaciones listas</label>
            <div class="paletas" id="paletas">
              @foreach (Tema::PALETAS as $paleta)
                <button type="button" class="paleta" title="Aplicar «{{ $paleta['nombre'] }}»"
                        data-colores="{{ implode(',', $paleta['colores']) }}">
                  <span class="paleta-tiras">
                    @foreach ($paleta['colores'] as $color)
                      <i style="background:{{ $color }}"></i>
                    @endforeach
                  </span>
                  <small>{{ $paleta['nombre'] }}</small>
                </button>
              @endforeach
            </div>
            <p class="ayuda">Un punto de partida. Después puedes ajustar cada color a mano.</p>
          </div>

          <div class="campo"><label>Colores de la marca</label>
            <div class="colores">
              <div class="color-c"><input id="a-color_principal" type="color" value="{{ $marca['principal'] }}" aria-label="Color principal"><small>Principal</small></div>
              <div class="color-c"><input id="a-color_acento" type="color" value="{{ $marca['acento'] }}" aria-label="Color de acento"><small>Acento</small></div>
              <div class="color-c"><input id="a-color_ingr" type="color" value="{{ $marca['realce'] }}" aria-label="Color destacado"><small>Destacado</small></div>
              <div class="color-c"><input id="a-color_fondo" type="color" value="{{ $marca['fondo'] }}" aria-label="Color de fondo"><small>Fondo</small></div>
            </div>
            <p class="ayuda">
              <b>Principal</b>: el texto y las piezas oscuras. <b>Acento</b>: botones y filtros.
              <b>Destacado</b>: los ingredientes. <b>Fondo</b>: el papel del menú.
              El resto de tonos (bordes, grises, sombras) se calcula solo a partir de estos cuatro.
            </p>
          </div>

          <div class="dos">
            <div class="campo"><label>Tipografía</label>
              <select id="a-tipografia">
                @foreach (Tema::FUENTES as $clave => $fuente)
                  <option value="{{ $clave }}" data-pista="{{ $fuente['pista'] }}"
                    @selected(($ajustes['tipografia'] ?? 'moderna') === $clave)>{{ $fuente['nombre'] }}</option>
                @endforeach
              </select>
              <p class="ayuda" id="pistaTipografia">{{ $fuenteSel['pista'] }}</p>
            </div>
            <div class="campo"><label>Esquinas</label>
              <select id="a-forma">
                @foreach (Tema::FORMAS as $clave => $forma)
                  <option value="{{ $clave }}" data-pista="{{ $forma['pista'] }}"
                    @selected(($ajustes['forma'] ?? 'suave') === $clave)>{{ $forma['nombre'] }}</option>
                @endforeach
              </select>
              <p class="ayuda" id="pistaForma">{{ $formaSel['pista'] }}</p>
            </div>
          </div>

          <div class="campo"><label>Modo de color</label>
            <select id="a-tema">
              @foreach (Tema::TEMAS as $clave => $modo)
                <option value="{{ $clave }}" data-pista="{{ $modo['pista'] }}"
                  @selected(Tema::tema($ajustes['tema'] ?? null) === $clave)>{{ $modo['nombre'] }}</option>
              @endforeach
            </select>
            <p class="ayuda" id="pistaTema">{{ Tema::TEMAS[Tema::tema($ajustes['tema'] ?? null)]['pista'] }}</p>
          </div>

          {{-- Vista previa: el dueño ve su marca aplicada antes de guardar. --}}
          <div class="campo" style="margin-bottom:0"><label>Vista previa</label>
            <div class="previa" id="previa" data-tema="{{ Tema::tema($ajustes['tema'] ?? null) }}"
                 style="--pv-marca:{{ $marca['principal'] }};--pv-acento:{{ $marca['acento'] }};
                        --pv-realce:{{ $marca['realce'] }};--pv-base:{{ $marca['fondo'] }};
                        --pv-r:{{ $formaSel['r'] }};--pv-pill:{{ $formaSel['pill'] }};
                        --pv-titulo:{{ $fuenteSel['titulo'] }},serif;--pv-texto-f:{{ $fuenteSel['texto'] }},sans-serif;
                        --pv-italica:{{ $fuenteSel['italica'] }};--pv-peso:{{ $fuenteSel['peso'] }}">
              <div class="pv-filo"></div>
              <div class="pv-hdr">
                <span class="pv-sello" id="pvSello">
                  @if (!empty($ajustes['logo']))
                    <img src="{{ asset($ajustes['logo']) }}" alt="">
                  @else
                    {{ $monograma }}
                  @endif
                </span>
                <b class="pv-nombre" id="pvNombre">{{ $nombreNegocio }}</b>
                <span class="pv-estado">Abierto</span>
              </div>
              <div class="pv-cpo">
                <div class="pv-chips"><span class="on">Todo</span><span>Café</span><span>Salados</span></div>
                <div class="pv-card">
                  <div class="pv-foto" id="pvFoto">{{ $monograma }}</div>
                  <div class="pv-txt">
                    <b>Capuchino</b>
                    <span class="pv-ingr">Espresso doble, leche vaporizada, canela</span>
                    <span class="pv-pie"><i class="pv-pz">$48</i><i class="pv-add">+</i></span>
                  </div>
                </div>
              </div>
            </div>
            <p class="ayuda">Una muestra del menú con tu marca. Guarda para aplicarlo de verdad.</p>
          </div>
        </div>

        <div class="panel">
          <h2>Código QR</h2>
          <div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">
            <div style="width:132px;height:132px;border-radius:11px;border:1px solid var(--linea);
              background:#fff;padding:8px;flex:none">
              <img src="{{ route('panel.qr') }}" alt="Código QR del menú" style="width:100%;height:100%">
            </div>
            <div style="flex:1;min-width:190px">
              <p style="font-size:13px;line-height:1.7;color:var(--cafe-2)">
                Imprime este código para las mesas, la barra y el mostrador.
                Apunta a tu menú (<b>{{ url('/') }}</b>), así que no cambia aunque edites productos.</p>
              <a class="btn btn-1" style="margin-top:12px" href="{{ route('panel.qr') }}?descargar=1" download>
                <svg><use href="#i-subir"/></svg> Descargar QR</a>
            </div>
          </div>
        </div>
      </div>
    </section>

  </div>
</div>

<!-- ===================== CAJÓN DE EDICIÓN ===================== -->
<div class="velo" id="velo"></div>
<aside class="cajon" id="cajon" role="dialog" aria-modal="true" aria-labelledby="cjTit">
  <div class="cajon-cab">
    <h2 id="cjTit">Editar producto</h2>
    <button class="ico-b" id="cerrarCajon" aria-label="Cerrar"><svg><use href="#i-x"/></svg></button>
  </div>
  <div class="cajon-cpo" id="cajonCpo"></div>
  <div class="cajon-pie">
    <button class="btn" id="cancelar">Cancelar</button>
    <button class="btn btn-1" id="guardar"><svg><use href="#i-ok"/></svg> Guardar cambios</button>
  </div>
</aside>

<div class="aviso" id="aviso"><svg><use href="#i-ok"/></svg><span id="avisoTxt"></span></div>

{{-- Datos reales inyectados desde MySQL --}}
<script>
  window.__PANEL = {
    csrf:  @json(csrf_token()),
    base:  @json(url('/panel/productos')),
    GRUPOS: @json($grupos),
    CATS:  @json($cats),
    P:     @json($productos),
    PROMOS:@json($promos),
    TEMA:  @json(Tema::paraPanel()),
    DIAS:  @json($dias),
    ESPECIALES: @json($especiales),
    maxSubidaKb: @json($maxSubidaKb),
  };
</script>
</body>
</html>
