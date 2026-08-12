/* ==========================================================
   Panel de administración
   Datos desde MySQL (window.__PANEL) y acciones de escritura
   contra endpoints reales de Laravel.
   ========================================================== */
import { encuadrar } from './recorte.js';

const D = window.__PANEL;
// Valores por defecto para que un despliegue a medias (JS nuevo con plantilla
// vieja, o al revés) no tumbe el panel entero por una lista que no llegó.
const GRUPOS = D.GRUPOS ?? [];   // [{id, nombre, subtitulo, visible}, ...]
const CATS   = D.CATS ?? [];     // [{id, nombre, grupo_id, visible}, ...]
const PROMOS = D.PROMOS ?? [];
const DIAS   = D.DIAS ?? [];   // [{dia, nombre, abre, cierra, cerrado}, ...]
const ESPECIALES = D.ESPECIALES ?? [];
const TEMA   = D.TEMA ?? { fuentes:{}, formas:{} };   // presets de identidad visual
const CSRF   = D.csrf;
const BASE   = D.base;        // /panel/productos
const P = (D.P ?? []).map(x => ({ sel: false, ...x }));

/* ---------- utilidades ---------- */
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];
const taza = '<svg><use href="#i-taza"/></svg>';
const sinFoto = '<svg><use href="#i-foto"/></svg>';
const esc = s => String(s ?? '')
  .replace(/&/g, '&amp;').replace(/"/g, '&quot;')
  .replace(/</g, '&lt;').replace(/>/g, '&gt;');

/* Texto legible sobre un color de marca. Réplica de App\Support\Tema::contraste():
   sin esto, un acento claro dejaría los botones con texto blanco ilegible. */
function contraste(hex){
  const n = hex.replace('#','');
  const partes = n.length === 3 ? [...n].map(c => c + c) : [n.slice(0,2), n.slice(2,4), n.slice(4,6)];
  const [r, g, b] = partes.map(x => {
    const c = parseInt(x, 16) / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  });
  const l = 0.2126 * r + 0.7152 * g + 0.0722 * b;
  return (1.05 / (l + 0.05)) >= ((l + 0.05) / 0.05) ? '#FFFFFF' : '#161514';
}

/* Iniciales del negocio. Réplica de App\Support\Tema::monograma(). */
function monograma(nombre){
  const menores = ['de','del','la','las','el','los','y','e','a','the','of'];
  const palabras = nombre.split(/[\s·\-–—]+/).filter(Boolean);
  const utiles = palabras.filter(p => !menores.includes(p.toLowerCase()));
  const base = (utiles.length ? utiles : palabras).slice(0, 2);
  return base.map(p => [...p][0]).join('').toUpperCase() || '·';
}

/* El panel lleva la marca del negocio, así que al guardar se repinta solo:
   de otro modo el dueño cambiaría los colores y no vería nada hasta recargar. */
function aplicarMarcaAlPanel(){
  const raiz = document.documentElement.style;
  const color = id => $(id)?.value;
  const marca = color('#a-color_principal'), acento = color('#a-color_acento');
  if (!marca || !acento) return;

  raiz.setProperty('--marca', marca);
  raiz.setProperty('--acento', acento);
  raiz.setProperty('--realce', color('#a-color_ingr'));
  raiz.setProperty('--base', color('#a-color_fondo'));
  raiz.setProperty('--marca-txt', contraste(marca));
  raiz.setProperty('--acento-txt', contraste(acento));
}

function avisar(msg, err=false){
  $('#avisoTxt').textContent = msg;
  const a = $('#aviso');
  a.classList.toggle('err', err);
  a.classList.add('on');
  clearTimeout(window._t); window._t = setTimeout(()=>a.classList.remove('on'), 2600);
}

const cab = extra => ({ 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', ...extra });

/* Añade el encuadre elegido al FormData. El servidor recorta el archivo
   original con estas fracciones; si no hay, guarda la imagen completa. */
function conRecorte(fd, recorte){
  if (recorte) for (const [k, v] of Object.entries(recorte)) fd.append(`recorte[${k}]`, v);
  return fd;
}

/* Lo que de verdad acepta este servidor (php.ini manda sobre la validación). */
const MAX_SUBIDA = (D.maxSubidaKb || 2048) * 1024;

/* Lee la respuesta de una subida y, si falló, propaga el mensaje del servidor.
   Tragárselo hacía que un "pesa demasiado" se viera como si no pasara nada. */
async function respuestaSubida(r){
  if (r.ok) return r.json();

  let mensaje = 'No se pudo subir la imagen';
  try {
    const e = await r.json();
    mensaje = e.errors ? Object.values(e.errors)[0][0] : (e.message || mensaje);
  } catch { /* respuesta sin JSON (413 del servidor web, por ejemplo) */
    if (r.status === 413) mensaje = 'La imagen pesa más de lo que acepta el servidor';
  }
  throw new Error(mensaje);
}
const catNombre = id => (CATS.find(c => c.id === id) || {}).nombre || '';

/* ==========================================================
   Vistas
   ========================================================== */
const TITULOS = {
  prod:['Productos','Administra tu catálogo completo'],
  cat:['Categorías','Crea, ordena y oculta las secciones del menú'],
  promo:['Promociones','Temporada y promociones fijas'],
  info:['Información','Datos, horarios e identidad de la cafetería'],
};
const ACCIONES = {
  prod:'<button class="btn btn-1" id="nuevo"><svg><use href="#i-mas"/></svg> Nuevo producto</button>',
  cat:'',
  promo:'<button class="btn btn-1" id="nuevaPromo"><svg><use href="#i-mas"/></svg> Nueva promoción</button>',
  info:'<button class="btn btn-1" id="guardarInfo"><svg><use href="#i-ok"/></svg> Guardar información</button>',
};

function irA(v){
  $$('.sb-b').forEach(b => b.classList.toggle('on', b.dataset.v === v));
  $$('.vista').forEach(s => s.classList.toggle('on', s.id === 'v-' + v));
  $('#tTit').textContent = TITULOS[v][0];
  $('#tSub').textContent = TITULOS[v][1];
  $('#tAcc').innerHTML = ACCIONES[v];
  menuLateral(false);
  window.scrollTo({top:0});
}
$$('.sb-b').forEach(b => b.dataset.v && b.addEventListener('click', () => irA(b.dataset.v)));

/* En móvil la barra lateral se despliega encima del contenido y tapa el botón
   que la abrió, así que necesita sus propias salidas: la X, el fondo y Escape. */
function menuLateral(abrir){
  $('#sb').classList.toggle('abierta', abrir);
  $('#sbVelo').classList.toggle('on', abrir);
  $('#hamb').setAttribute('aria-expanded', abrir);
}
$('#hamb').addEventListener('click', () => menuLateral(!$('#sb').classList.contains('abierta')));
$('#sbCerrar').addEventListener('click', () => menuLateral(false));
$('#sbVelo').addEventListener('click', () => menuLateral(false));
document.addEventListener('keydown', e => {
  if (e.key === 'Escape' && $('#sb').classList.contains('abierta')) menuLateral(false);
});

/* ==========================================================
   Tabla de productos
   ========================================================== */
$('#fCat').innerHTML = '<option value="todo">Todas las categorías</option>' +
  CATS.map(c => `<option value="${c.id}">${esc(c.nombre)}</option>`).join('');

function filtrados(){
  const q = $('#q').value.trim().toLowerCase();
  const cat = $('#fCat').value, est = $('#fEst').value;
  return P.filter(it => {
    if (cat !== 'todo' && it.cat != cat) return false;
    if (est === 'disp' && it.out) return false;
    if (est === 'out' && !it.out) return false;
    if (q && !(it.n + ' ' + (it.ing||'') + ' ' + (it.op||[]).join(' ')).toLowerCase().includes(q)) return false;
    return true;
  });
}

function precioCel(it){
  if (it.pv) return it.pv.map(([e,p]) => `<span class="par">${esc(e)} <b>$${p}</b></span>`).join('');
  return `<span class="uni">$${it.p}</span>`;
}

function pintarTabla(){
  const lista = filtrados();
  const tb = $('#tb');

  if (!lista.length){
    tb.innerHTML = `<tr><td colspan="7"><div class="vacio">
      <b>Ningún producto coincide</b>Cambia los filtros o busca otra palabra.</div></td></tr>`;
  } else {
    tb.innerHTML = lista.map(it => `
      <tr data-id="${it.id}" class="${it.out?'agotado':''} ${it.sel?'sel-on':''}">
        <td><input type="checkbox" class="chk fila-chk" ${it.sel?'checked':''} aria-label="Seleccionar ${esc(it.n)}"></td>
        <td>
          <div class="celda-prod">
            <div class="miniF">${it.thumb ? `<img src="${it.thumb}" alt="" loading="lazy">` : sinFoto}</div>
            <div>
              <div class="p-nom">${esc(it.n)}</div>
              ${it.ing?`<div class="p-sub">${esc(it.ing)}</div>`:
                it.op?`<div class="p-sub">${it.op.length} opciones</div>`:''}
            </div>
          </div>
        </td>
        <td><span class="pill">${esc(it.s)}</span></td>
        <td class="precio-cel">${precioCel(it)}</td>
        <td>${it.c?`<span class="granito" title="Contiene café">${taza}</span>`:'<span style="color:var(--linea)">—</span>'}</td>
        <td>
          <label class="sw">
            <input type="checkbox" class="sw-disp" ${it.out?'':'checked'} aria-label="Disponibilidad de ${esc(it.n)}">
            <span class="pista"></span>
            <span class="txt">${it.out?'Agotado':'Disponible'}</span>
          </label>
        </td>
        <td class="col-acc">
          <button class="ico-b b-edit" aria-label="Editar ${esc(it.n)}"><svg><use href="#i-lapiz"/></svg></button>
          <button class="ico-b b-del" aria-label="Eliminar ${esc(it.n)}"><svg><use href="#i-bote"/></svg></button>
        </td>
      </tr>`).join('');
  }

  // KPIs
  $('#k1').textContent = P.length;
  $('#k2').textContent = P.filter(x=>!x.out).length;
  $('#k3').textContent = P.filter(x=>x.out).length;
  $('#k4').textContent = P.filter(x=>x.c).length;
  $('#cntProd').textContent = P.length;

  // selección
  const n = P.filter(x=>x.sel).length;
  $('#bulk').classList.toggle('on', n > 0);
  $('#bulkN').textContent = n === 1 ? '1 seleccionado' : `${n} seleccionados`;
  $('#chkAll').checked = lista.length > 0 && lista.every(x=>x.sel);
}

['#q','#fCat','#fEst'].forEach(s => $(s).addEventListener('input', pintarTabla));

$('#chkAll').addEventListener('change', e => {
  filtrados().forEach(it => it.sel = e.target.checked);
  pintarTabla();
});

$('#tb').addEventListener('change', e => {
  const tr = e.target.closest('tr'); if (!tr) return;
  const it = P.find(x => x.id == tr.dataset.id);
  if (e.target.classList.contains('fila-chk')){ it.sel = e.target.checked; pintarTabla(); }

  // ---- Toggle de disponibilidad: endpoint real, con rollback ----
  if (e.target.classList.contains('sw-disp')){
    const cb = e.target;
    const quiereDisp = cb.checked;
    cb.disabled = true;
    fetch(`${BASE}/${it.id}/disponibilidad`, { method:'PATCH', headers: cab() })
      .then(r => { if (!r.ok) throw new Error(); return r.json(); })
      .then(d => { it.out = d.disponible ? 0 : 1; avisar(d.mensaje); })
      .catch(() => { it.out = quiereDisp ? 1 : 0; avisar('No se pudo guardar', true); })
      .finally(() => { cb.disabled = false; pintarTabla(); });
  }
});

$('#tb').addEventListener('click', e => {
  const tr = e.target.closest('tr'); if (!tr) return;
  const it = P.find(x => x.id == tr.dataset.id);
  if (e.target.closest('.b-edit')) abrirCajon(it);

  // ---- Borrado real ----
  if (e.target.closest('.b-del')){
    if (!confirm(`¿Eliminar “${it.n}” del catálogo?`)) return;
    fetch(`${BASE}/${it.id}`, { method:'DELETE', headers: cab() })
      .then(r => { if (!r.ok) throw new Error(); return r.json(); })
      .then(() => { P.splice(P.indexOf(it),1); avisar(`${it.n} se eliminó`); pintarTabla(); })
      .catch(() => avisar('No se pudo eliminar', true));
  }
});

/* ---- Acciones masivas reales ---- */
$('#bulk').addEventListener('click', e => {
  const b = e.target.closest('[data-bulk]'); if (!b) return;
  const sel = P.filter(x=>x.sel), ids = sel.map(x=>x.id), n = ids.length;
  if (!n) return;
  const accion = ({ out:'agotado', disp:'disponible', del:'eliminar' })[b.dataset.bulk];
  if (b.dataset.bulk === 'del' && !confirm(`¿Eliminar ${n} productos del catálogo?`)) return;

  fetch(`${BASE}/masivo`, {
    method:'POST',
    headers: cab({ 'Content-Type':'application/json' }),
    body: JSON.stringify({ accion, ids }),
  })
    .then(r => { if (!r.ok) throw new Error(); return r.json(); })
    .then(d => {
      if (b.dataset.bulk === 'del'){ sel.forEach(x => P.splice(P.indexOf(x),1)); avisar(`${d.total} productos eliminados`); }
      else if (b.dataset.bulk === 'out'){ sel.forEach(x => x.out = 1); avisar(`${d.total} productos marcados como agotados`); }
      else { sel.forEach(x => x.out = 0); avisar(`${d.total} productos vuelven a estar disponibles`); }
      P.forEach(x => x.sel = false);
      pintarTabla();
    })
    .catch(() => avisar('No se pudo completar la acción', true));
});

/* ==========================================================
   Cajón de edición — crear / editar con guardado REAL
   ========================================================== */
let editId = null;   // null = producto nuevo
let form = null;     // estado del formulario en edición
let modo = 'producto';   // 'producto' | 'promo' — qué guarda el botón del cajón
let editPromoId = null;  // null = promo nueva
let promoImagen = { file:null, recorte:null, quitar:false };

/* Atajos para no teclear las presentaciones más comunes. Son solo eso:
   se pueden editar y borrar como cualquier otra fila. */
const PLANTILLAS = {
  uni:     { etiqueta: 'Precio único', filas: [''] },
  temp:    { etiqueta: 'Caliente / Frío', filas: ['Caliente', 'Frío'] },
  formato: { etiqueta: 'Crepa / Waffle', filas: ['Crepa', 'Waffle'] },
  tamano:  { etiqueta: 'Chico / Mediano / Grande', filas: ['Chico', 'Mediano', 'Grande'] },
};

function estadoDesde(f){
  // Una variante sin etiqueta = precio único. Cualquier otra etiqueta vale.
  const variantes = (f?.variantes ?? []).map(v => ({
    etiqueta: v.etiqueta ?? '', precio: v.precio ?? '',
  }));

  return {
    nombre: f?.nombre ?? '',
    categoria_id: f?.categoria_id ?? (CATS[0] && CATS[0].id),
    ing: f?.ingredientes ?? '',
    thumb: f?.thumb ?? null,
    fotoFile: null,
    recorte: null,
    variantes: variantes.length ? variantes : [{ etiqueta:'', precio:'' }],
    grupos: (f?.grupos_opcion ?? []).map(g => ({
      titulo: g.titulo ?? '',
      min: g.min ?? 1,
      max: g.max ?? 1,
      opciones: (g.opciones ?? []).map(o => ({
        nombre: o.nombre ?? '', precio_extra: o.precio_extra ?? 0,
      })),
    })),
    flags: {
      disp: f ? f.disponible : true,
      cafe: f ? f.contiene_cafe : false,
      dest: f ? f.destacado : false,
    },
  };
}

function htmlVariantes(st){
  const filas = st.variantes.map((v, i) => `
    <div class="var-fila" data-i="${i}">
      <input class="v-etiqueta" value="${esc(v.etiqueta)}" placeholder="Sin etiqueta = precio único"
        aria-label="Nombre de la presentación ${i + 1}">
      <input class="v-precio" type="number" min="0" step="0.5" value="${esc(v.precio)}"
        placeholder="0" aria-label="Precio de la presentación ${i + 1}">
      <button type="button" class="ico-b v-quitar" aria-label="Quitar esta presentación"
        ${st.variantes.length === 1 ? 'disabled' : ''}><svg><use href="#i-bote"/></svg></button>
    </div>`).join('');

  return `${filas}
    <button type="button" class="btn mini" id="v-agregar">
      <svg><use href="#i-mas"/></svg> Agregar presentación</button>`;
}

function htmlGrupos(st){
  if (!st.grupos.length){
    return `<p class="ayuda" style="margin-bottom:10px">
      Este producto no lleva opciones. Agrégalas si el cliente debe elegir algo
      (una esencia, la proteína, el tipo de leche…).</p>`;
  }

  return st.grupos.map((g, gi) => `
    <div class="grupo-caja" data-g="${gi}">
      <div class="grupo-cab">
        <input class="g-titulo" value="${esc(g.titulo)}" placeholder="Ej. Elige tu esencia"
          aria-label="Título del grupo de opciones ${gi + 1}">
        <button type="button" class="ico-b g-quitar" aria-label="Quitar este grupo de opciones">
          <svg><use href="#i-bote"/></svg></button>
      </div>
      <div class="dos" style="margin-bottom:9px">
        <div><label class="mini-lbl">Mínimo a elegir</label>
          <input class="g-min" type="number" min="0" max="20" value="${g.min}"></div>
        <div><label class="mini-lbl">Máximo a elegir</label>
          <input class="g-max" type="number" min="1" max="20" value="${g.max}"></div>
      </div>
      ${g.opciones.map((o, oi) => `
        <div class="op-fila" data-o="${oi}">
          <input class="o-nombre" value="${esc(o.nombre)}" placeholder="Ej. Avellana"
            aria-label="Nombre de la opción ${oi + 1}">
          <input class="o-extra" type="number" min="0" step="0.5" value="${esc(o.precio_extra)}"
            placeholder="0" aria-label="Costo extra de la opción ${oi + 1}">
          <button type="button" class="ico-b o-quitar" aria-label="Quitar esta opción">
            <svg><use href="#i-x"/></svg></button>
        </div>`).join('')}
      <button type="button" class="btn mini o-agregar">
        <svg><use href="#i-mas"/></svg> Agregar opción</button>
    </div>`).join('');
}

function renderCajon(st){
  $('#cajonCpo').innerHTML = `
    <div class="campo">
      <label>Foto del producto</label>
      <input type="file" id="f-foto-input" accept="image/jpeg,image/png,image/webp" hidden>
      <div class="suelta" id="f-suelta">
        ${st.thumb ? `<img src="${esc(st.thumb)}" alt="Foto actual">` : '<svg><use href="#i-subir"/></svg>'}
        ${st.thumb ? 'Haz clic para cambiar la foto' : 'Arrastra la foto o haz clic para elegirla'}<br>
        <small style="font-size:11.5px">Se optimiza y recorta sola a 800px · WebP</small>
      </div>
    </div>
    <div class="campo"><label>Nombre</label>
      <input id="f-nombre" value="${esc(st.nombre)}" placeholder="Ej. Capuchino Cremoso"></div>
    <div class="campo"><label>Categoría</label>
      <select id="f-cat">${CATS.map(c=>`<option value="${c.id}" ${c.id===st.categoria_id?'selected':''}>${esc(c.nombre)}</option>`).join('')}</select></div>
    <div class="campo"><label>Ingredientes o descripción</label>
      <textarea id="f-ing" placeholder="Se muestra en rojo debajo del nombre">${esc(st.ing)}</textarea></div>

    <div class="campo">
      <label>Precios y presentaciones</label>
      <div class="tabs-p">
        ${Object.entries(PLANTILLAS).map(([k, p]) =>
          `<button type="button" class="tab-p" data-tipo="${k}">${p.etiqueta}</button>`).join('')}
      </div>
      <div id="f-variantes">${htmlVariantes(st)}</div>
      <p class="ayuda">
        Una sola fila sin etiqueta = precio único. Si el producto se vende en
        varias presentaciones, ponle nombre a cada una (Chico, Grande, 16 oz…).
        Los botones de arriba solo rellenan las filas más comunes.
      </p>
    </div>

    <div class="campo">
      <label>Opciones a elegir</label>
      <div id="f-grupos">${htmlGrupos(st)}</div>
      <button type="button" class="btn mini" id="g-agregar">
        <svg><use href="#i-mas"/></svg> Agregar grupo de opciones</button>
      <p class="ayuda">
        Cada grupo es una pregunta al cliente. Puedes tener varios: por ejemplo
        “Elige tu proteína” y “Elige tu aderezo” en el mismo platillo.
      </p>
    </div>

    <div style="margin-top:20px;padding-top:6px;border-top:1px solid var(--linea-2)">
      <div class="fila-sw">
        <div><b>Disponible</b><small>Si lo apagas aparece “Agotado” en el menú</small></div>
        <label class="sw"><input id="f-disp" type="checkbox" ${st.flags.disp?'checked':''}><span class="pista"></span></label>
      </div>
      <div class="fila-sw">
        <div><b>Contiene café</b><small>Le pone el granito y lo oculta del filtro “sin cafeína”</small></div>
        <label class="sw"><input id="f-cafe" type="checkbox" ${st.flags.cafe?'checked':''}><span class="pista"></span></label>
      </div>
      <div class="fila-sw">
        <div><b>Destacado</b><small>Aparece primero dentro de su categoría</small></div>
        <label class="sw"><input id="f-dest" type="checkbox" ${st.flags.dest?'checked':''}><span class="pista"></span></label>
      </div>
    </div>`;
}

function cajonCargando(){
  $('#cajonCpo').innerHTML = `<div class="vacio"><b>Cargando…</b></div>`;
}

function abrirCajon(it){
  modo = 'producto';
  editId = it ? it.id : null;
  $('#cjTit').textContent = editId ? 'Editar producto' : 'Nuevo producto';
  $('#velo').classList.add('on');
  $('#cajon').classList.add('on');

  if (editId){
    cajonCargando();
    fetch(`${BASE}/${editId}/edicion`, { headers: cab() })
      .then(r => { if (!r.ok) throw new Error(); return r.json(); })
      .then(f => { form = estadoDesde(f); renderCajon(form); })
      .catch(() => { avisar('No se pudo cargar el producto', true); cerrarCajon(); });
  } else {
    form = estadoDesde(null);
    renderCajon(form);
  }
}

function cerrarCajon(){ $('#velo').classList.remove('on'); $('#cajon').classList.remove('on'); }
$('#velo').addEventListener('click', cerrarCajon);
$('#cerrarCajon').addEventListener('click', cerrarCajon);
$('#cancelar').addEventListener('click', cerrarCajon);
document.addEventListener('keydown', e => e.key === 'Escape' && cerrarCajon());
$('#tAcc').addEventListener('click', e => {
  if (e.target.closest('#nuevo')) abrirCajon(null);
  if (e.target.closest('#nuevaPromo')) abrirPromo(null);
  if (e.target.closest('#guardarInfo')) guardarInfo();
});

// Interacciones dentro del cajón
$('#cajonCpo').addEventListener('click', e => {
  // abrir el selector de archivo al hacer clic en la zona de la foto
  if (e.target.closest('#f-suelta')){ $('#f-foto-input').click(); return; }
  if (e.target.closest('#pf-suelta')){ $('#pf-img-input').click(); return; }

  // quitar la imagen de la promoción (se confirma al guardar)
  if (e.target.closest('#pf-img-quitar')){
    promoImagen = { file:null, recorte:null, quitar:true };
    $('#pf-suelta').innerHTML =
      '<svg><use href="#i-subir"/></svg>Se quitará al guardar<br>' +
      '<small style="font-size:11.5px">Haz clic para elegir otra en su lugar</small>';
    e.target.closest('#pf-img-quitar').remove();
    return;
  }

  /* ---------- presentaciones ---------- */

  // plantilla: rellena las filas más comunes sin perder los precios ya escritos
  const tab = e.target.closest('.tab-p');
  if (tab){
    sincronizarProducto();
    const previos = form.variantes;
    form.variantes = PLANTILLAS[tab.dataset.tipo].filas.map((etiqueta, i) => ({
      etiqueta,
      precio: previos[i] ? previos[i].precio : '',
    }));
    repintarVariantes();
    return;
  }

  if (e.target.closest('#v-agregar')){
    sincronizarProducto();
    form.variantes.push({ etiqueta:'', precio:'' });
    repintarVariantes();
    $$('#f-variantes .v-etiqueta').at(-1).focus();
    return;
  }

  const quitarVar = e.target.closest('.v-quitar');
  if (quitarVar){
    sincronizarProducto();
    form.variantes.splice(+quitarVar.closest('.var-fila').dataset.i, 1);
    if (!form.variantes.length) form.variantes.push({ etiqueta:'', precio:'' });
    repintarVariantes();
    return;
  }

  /* ---------- grupos de opciones ---------- */

  if (e.target.closest('#g-agregar')){
    sincronizarProducto();
    form.grupos.push({ titulo:'', min:1, max:1, opciones:[{ nombre:'', precio_extra:0 }] });
    repintarGrupos();
    $$('#f-grupos .g-titulo').at(-1).focus();
    return;
  }

  const quitarGrupo = e.target.closest('.g-quitar');
  if (quitarGrupo){
    sincronizarProducto();
    form.grupos.splice(+quitarGrupo.closest('.grupo-caja').dataset.g, 1);
    repintarGrupos();
    return;
  }

  const agregarOp = e.target.closest('.o-agregar');
  if (agregarOp){
    sincronizarProducto();
    const gi = +agregarOp.closest('.grupo-caja').dataset.g;
    form.grupos[gi].opciones.push({ nombre:'', precio_extra:0 });
    repintarGrupos();
    $$(`#f-grupos .grupo-caja[data-g="${gi}"] .o-nombre`).at(-1).focus();
    return;
  }

  const quitarOp = e.target.closest('.o-quitar');
  if (quitarOp){
    sincronizarProducto();
    const gi = +quitarOp.closest('.grupo-caja').dataset.g;
    const oi = +quitarOp.closest('.op-fila').dataset.o;
    form.grupos[gi].opciones.splice(oi, 1);
    // Un grupo sin opciones no tiene sentido: se queda una fila vacía.
    if (!form.grupos[gi].opciones.length) form.grupos[gi].opciones.push({ nombre:'', precio_extra:0 });
    repintarGrupos();
  }
});

// Enter dentro de una fila agrega otra igual, para capturar de corrido.
$('#cajonCpo').addEventListener('keydown', e => {
  if (e.key !== 'Enter') return;

  if (e.target.classList.contains('v-etiqueta') || e.target.classList.contains('v-precio')){
    e.preventDefault();
    sincronizarProducto();
    form.variantes.push({ etiqueta:'', precio:'' });
    repintarVariantes();
    $$('#f-variantes .v-etiqueta').at(-1).focus();
    return;
  }

  if (e.target.classList.contains('o-nombre') || e.target.classList.contains('o-extra')){
    e.preventDefault();
    sincronizarProducto();
    const gi = +e.target.closest('.grupo-caja').dataset.g;
    form.grupos[gi].opciones.push({ nombre:'', precio_extra:0 });
    repintarGrupos();
    $$(`#f-grupos .grupo-caja[data-g="${gi}"] .o-nombre`).at(-1).focus();
  }
});

/**
 * Vuelca lo escrito en pantalla al estado, antes de redibujar cualquier lista.
 * Sin esto, agregar una fila borraría lo que el dueño acababa de teclear.
 */
function sincronizarProducto(){
  if (!form || modo !== 'producto') return;

  const variantes = $$('#f-variantes .var-fila');
  if (variantes.length){
    form.variantes = variantes.map(fila => ({
      etiqueta: fila.querySelector('.v-etiqueta').value,
      precio:   fila.querySelector('.v-precio').value,
    }));
  }

  const grupos = $$('#f-grupos .grupo-caja');
  if (grupos.length || !form.grupos.length){
    form.grupos = grupos.map(caja => ({
      titulo: caja.querySelector('.g-titulo').value,
      min:    caja.querySelector('.g-min').value,
      max:    caja.querySelector('.g-max').value,
      opciones: [...caja.querySelectorAll('.op-fila')].map(fila => ({
        nombre:       fila.querySelector('.o-nombre').value,
        precio_extra: fila.querySelector('.o-extra').value,
      })),
    }));
  }
}

const repintarVariantes = () => { $('#f-variantes').innerHTML = htmlVariantes(form); };
const repintarGrupos = () => { $('#f-grupos').innerHTML = htmlGrupos(form); };
// seleccionar / arrastrar la foto  ·  mostrar/ocultar fechas de promo fija
$('#cajonCpo').addEventListener('change', e => {
  if (e.target.id === 'f-foto-input' && e.target.files[0]) fijarFoto(e.target.files[0]);
  if (e.target.id === 'pf-img-input' && e.target.files[0]) fijarImagenPromo(e.target.files[0]);
  if (e.target.id === 'pf-fija') $('#pf-fechas').hidden = e.target.checked;
});
$('#cajonCpo').addEventListener('dragover', e => {
  if (e.target.closest('#f-suelta') || e.target.closest('#pf-suelta')) e.preventDefault();
});
$('#cajonCpo').addEventListener('drop', e => {
  const file = e.dataTransfer.files[0];
  if (!file) return;
  if (e.target.closest('#f-suelta')){ e.preventDefault(); fijarFoto(file); }
  if (e.target.closest('#pf-suelta')){ e.preventDefault(); fijarImagenPromo(file); }
});

async function fijarImagenPromo(file){
  // Banner: la misma proporción con la que se ve la tarjeta en el menú.
  const elegido = await encuadrar(file, {
    aspecto: 1200 / 540,
    titulo: 'Encuadra la imagen de la promoción',
    ayuda: 'La tarjeta del menú es apaisada: comprueba que no se corte lo importante.',
    limiteBytes: MAX_SUBIDA,
  });
  if (!elegido) return;

  promoImagen = { file: elegido.archivo, recorte: elegido.recorte, quitar:false };
  $('#pf-suelta').innerHTML =
    `<img src="${URL.createObjectURL(elegido.archivo)}" alt="Vista previa">Imagen lista para subir<br>
     <small style="font-size:11.5px">Se procesa al guardar · encuadre elegido</small>`;
  const quitar = $('#pf-img-quitar'); if (quitar) quitar.remove();
}
async function fijarFoto(file){
  // Cuadrada: es como se ve en la miniatura de la tabla y en la tarjeta del menú.
  const elegido = await encuadrar(file, {
    aspecto: 1,
    titulo: 'Encuadra la foto del producto',
    ayuda: 'Arrastra para mover y usa la barra para acercar. Lo que quede dentro del marco es lo que verá el cliente.',
    limiteBytes: MAX_SUBIDA,
  });
  if (!elegido) return;   // canceló

  form.fotoFile = elegido.archivo;
  form.recorte = elegido.recorte;
  $('#f-suelta').innerHTML =
    `<img src="${URL.createObjectURL(elegido.archivo)}" alt="Vista previa">Foto lista para subir<br>
     <small style="font-size:11.5px">Se procesa al guardar · encuadre elegido</small>`;
}

function recolectar(){
  sincronizarProducto();

  // Una fila sin precio se descarta: es una que quedó a medio llenar.
  const variantes = form.variantes
    .filter(v => String(v.precio).trim() !== '')
    .map(v => ({ etiqueta: v.etiqueta.trim(), precio: parseFloat(v.precio) }));

  // Igual con los grupos: sin opciones con nombre, el grupo no se manda.
  const grupos_opcion = form.grupos
    .map(g => ({
      titulo: g.titulo.trim() || 'Elige una opción',
      min: parseInt(g.min, 10) || 0,
      max: parseInt(g.max, 10) || 1,
      opciones: g.opciones
        .filter(o => o.nombre.trim() !== '')
        .map(o => ({
          nombre: o.nombre.trim(),
          precio_extra: parseFloat(o.precio_extra) || 0,
        })),
    }))
    .filter(g => g.opciones.length);

  return {
    nombre: $('#f-nombre').value.trim(),
    categoria_id: parseInt($('#f-cat').value, 10),
    ingredientes: $('#f-ing').value.trim() || null,
    disponible: $('#f-disp').checked,
    contiene_cafe: $('#f-cafe').checked,
    destacado: $('#f-dest').checked,
    variantes,
    grupos_opcion,
  };
}

$('#guardar').addEventListener('click', () => {
  if (modo === 'promo') { guardarPromo(); return; }

  const payload = recolectar();
  if (!payload.nombre) { avisar('El nombre es obligatorio', true); return; }
  if (!payload.variantes.length) { avisar('Falta al menos un precio', true); return; }

  // Con varias presentaciones, cada una necesita su nombre para distinguirlas.
  if (payload.variantes.length > 1 && payload.variantes.some(v => !v.etiqueta)) {
    avisar('Ponle nombre a cada presentación (Chico, Grande…)', true); return;
  }
  const malRango = payload.grupos_opcion.find(g => g.max < g.min);
  if (malRango) {
    avisar(`En “${malRango.titulo}” el máximo no puede ser menor que el mínimo`, true); return;
  }

  const btn = $('#guardar'); btn.disabled = true;
  const url = editId ? `${BASE}/${editId}` : BASE;
  const method = editId ? 'PUT' : 'POST';
  const fotoFile = form.fotoFile, fotoRecorte = form.recorte;

  fetch(url, { method, headers: cab({ 'Content-Type':'application/json' }), body: JSON.stringify(payload) })
    .then(async r => {
      if (r.status === 422){ const e = await r.json(); throw new Error(Object.values(e.errors)[0][0]); }
      if (!r.ok) throw new Error('No se pudo guardar');
      return r.json();
    })
    .then(async d => {
      const pid = d.producto.id;
      let prod = d.producto;
      let aviso = d.mensaje;
      let error = false;
      // Si se eligió foto, se sube ahora que el producto ya existe.
      if (fotoFile){
        try { prod = await subirFoto(pid, fotoFile, fotoRecorte); }
        catch (e) { aviso = `Producto guardado, pero la foto no: ${e.message}`; error = true; }
      }
      aplicarProducto(pid, prod);
      avisar(aviso, error);
      cerrarCajon();
      pintarTabla();
    })
    .catch(err => avisar(err.message || 'No se pudo guardar', true))
    .finally(() => { btn.disabled = false; });
});

function subirFoto(id, file, recorte){
  const fd = new FormData();
  fd.append('foto', file);
  return fetch(`${BASE}/${id}/foto`, { method:'POST', headers: cab(), body: conRecorte(fd, recorte) })
    .then(respuestaSubida)
    .then(d => d.producto);
}

function aplicarProducto(pid, prod){
  const nuevo = { sel:false, ...prod };
  const i = P.findIndex(x => x.id === (editId ?? pid));
  if (i >= 0) P[i] = nuevo; else P.push(nuevo);
}

/* ==========================================================
   Grupos y secciones del menú
   Alta, renombrado, borrado, visibilidad y reordenado.
   ========================================================== */

/** Petición JSON con manejo de errores de validación del servidor. */
function pedirJson(url, method, cuerpo){
  const opciones = { method, headers: cab(cuerpo ? { 'Content-Type':'application/json' } : {}) };
  if (cuerpo) opciones.body = JSON.stringify(cuerpo);

  return fetch(url, opciones).then(async r => {
    const d = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(d.mensaje || (d.errors ? Object.values(d.errors)[0][0] : 'No se pudo guardar'));
    return d;
  });
}

const seccionesDe = id => CATS.filter(c => c.grupo_id === id);
const cuantos = (n, uno, varios) => `${n} ${n === 1 ? uno : varios}`;

function pintarCategorias(){
  $('#listaCat').innerHTML = GRUPOS.map(g => {
    const secciones = seccionesDe(g.id);

    return `
      <div class="grupo-bloque ${g.visible?'':'oculto'}" data-grupo="${g.id}">
        <div class="grupo-encab">
          <input class="gr-nombre" value="${esc(g.nombre)}" maxlength="60"
            aria-label="Nombre del grupo ${esc(g.nombre)}">
          <span class="pill">${cuantos(secciones.length, 'sección', 'secciones')}</span>
          <label class="sw" title="Mostrar u ocultar el grupo entero">
            <input type="checkbox" class="gr-vis" ${g.visible?'checked':''}
              aria-label="Visibilidad del grupo ${esc(g.nombre)}"><span class="pista"></span>
          </label>
          <button type="button" class="ico-b gr-del" aria-label="Eliminar el grupo ${esc(g.nombre)}">
            <svg><use href="#i-bote"/></svg></button>
        </div>
        <input class="gr-subtitulo" value="${esc(g.subtitulo)}" maxlength="120"
          placeholder="Frase corta bajo el título (opcional)"
          aria-label="Subtítulo del grupo ${esc(g.nombre)}">

        <div class="cat-lista">
          ${secciones.map(c => `
            <div class="cat-row" draggable="true" data-id="${c.id}">
              <span class="agarre" aria-hidden="true">⣿</span>
              <input class="cat-nombre" value="${esc(c.nombre)}" maxlength="80"
                aria-label="Nombre de la sección ${esc(c.nombre)}">
              <span class="pill">${cuantos(P.filter(p => p.cat === c.id).length, 'prod.', 'prod.')}</span>
              <label class="sw"><input type="checkbox" class="cat-vis" ${c.visible?'checked':''}
                aria-label="Visibilidad de ${esc(c.nombre)}"><span class="pista"></span></label>
              <button type="button" class="ico-b cat-del" aria-label="Eliminar la sección ${esc(c.nombre)}">
                <svg><use href="#i-bote"/></svg></button>
            </div>`).join('') ||
            '<p class="ayuda" style="padding:10px 0">Este grupo todavía no tiene secciones.</p>'}
          <button type="button" class="btn mini cat-nueva">
            <svg><use href="#i-mas"/></svg> Agregar sección aquí</button>
        </div>
      </div>`;
  }).join('') + `
    <button type="button" class="btn btn-1" id="grupoNuevo" style="margin-top:18px">
      <svg><use href="#i-mas"/></svg> Agregar grupo</button>`;
}
pintarCategorias();

/* ---------- interruptores de visibilidad ---------- */
$('#listaCat').addEventListener('change', e => {
  const cb = e.target;

  if (cb.classList.contains('cat-vis')){
    const c = CATS.find(x => x.id == cb.closest('.cat-row').dataset.id);
    cb.disabled = true;
    pedirJson(`/panel/categorias/${c.id}/visibilidad`, 'PATCH')
      .then(d => { c.visible = d.visible; avisar(d.mensaje); })
      .catch(err => { cb.checked = !cb.checked; avisar(err.message, true); })
      .finally(() => { cb.disabled = false; });
    return;
  }

  if (cb.classList.contains('gr-vis')){
    const bloque = cb.closest('.grupo-bloque');
    const g = GRUPOS.find(x => x.id == bloque.dataset.grupo);
    cb.disabled = true;
    pedirJson(`/panel/grupos/${g.id}/visibilidad`, 'PATCH')
      .then(d => { g.visible = d.visible; bloque.classList.toggle('oculto', !d.visible); avisar(d.mensaje); })
      .catch(err => { cb.checked = !cb.checked; avisar(err.message, true); })
      .finally(() => { cb.disabled = false; });
  }
});

/* ---------- renombrar al salir del campo ---------- */
$('#listaCat').addEventListener('focusout', e => {
  const campo = e.target;

  if (campo.classList.contains('cat-nombre')){
    const c = CATS.find(x => x.id == campo.closest('.cat-row').dataset.id);
    const nombre = campo.value.trim();
    if (!nombre || nombre === c.nombre){ campo.value = c.nombre; return; }

    pedirJson(`/panel/categorias/${c.id}`, 'PUT', { nombre, grupo_id: c.grupo_id })
      .then(d => { Object.assign(c, d.categoria); avisar(d.mensaje); pintarTabla(); })
      .catch(err => { campo.value = c.nombre; avisar(err.message, true); });
    return;
  }

  if (campo.classList.contains('gr-nombre') || campo.classList.contains('gr-subtitulo')){
    const bloque = campo.closest('.grupo-bloque');
    const g = GRUPOS.find(x => x.id == bloque.dataset.grupo);
    const nombre = bloque.querySelector('.gr-nombre').value.trim();
    const subtitulo = bloque.querySelector('.gr-subtitulo').value.trim();
    if (!nombre){ bloque.querySelector('.gr-nombre').value = g.nombre; return; }
    if (nombre === g.nombre && subtitulo === g.subtitulo) return;

    pedirJson(`/panel/grupos/${g.id}`, 'PUT', { nombre, subtitulo })
      .then(d => { Object.assign(g, d.grupo); avisar(d.mensaje); })
      .catch(err => {
        bloque.querySelector('.gr-nombre').value = g.nombre;
        bloque.querySelector('.gr-subtitulo').value = g.subtitulo;
        avisar(err.message, true);
      });
  }
});

// Enter confirma sin tener que hacer clic fuera.
$('#listaCat').addEventListener('keydown', e => {
  if (e.key === 'Enter' && e.target.matches('.cat-nombre, .gr-nombre, .gr-subtitulo')){
    e.preventDefault(); e.target.blur();
  }
});

/* ---------- altas y bajas ---------- */
$('#listaCat').addEventListener('click', e => {
  // grupo nuevo
  if (e.target.closest('#grupoNuevo')){
    const nombre = prompt('¿Cómo se llama el grupo nuevo?\n(Es uno de los filtros grandes del menú: Café, Fríos, Salados…)');
    if (!nombre || !nombre.trim()) return;

    pedirJson('/panel/grupos', 'POST', { nombre: nombre.trim() })
      .then(d => { GRUPOS.push(d.grupo); pintarCategorias(); avisar(d.mensaje); })
      .catch(err => avisar(err.message, true));
    return;
  }

  // sección nueva dentro de un grupo
  const nueva = e.target.closest('.cat-nueva');
  if (nueva){
    const g = GRUPOS.find(x => x.id == nueva.closest('.grupo-bloque').dataset.grupo);
    const nombre = prompt(`¿Cómo se llama la sección nueva dentro de “${g.nombre}”?`);
    if (!nombre || !nombre.trim()) return;

    pedirJson('/panel/categorias', 'POST', { nombre: nombre.trim(), grupo_id: g.id })
      .then(d => {
        CATS.push(d.categoria);
        pintarCategorias(); refrescarSelectorCategorias();
        avisar(d.mensaje);
      })
      .catch(err => avisar(err.message, true));
    return;
  }

  // borrar sección
  const borrarCat = e.target.closest('.cat-del');
  if (borrarCat){
    const c = CATS.find(x => x.id == borrarCat.closest('.cat-row').dataset.id);
    if (!confirm(`¿Eliminar la sección “${c.nombre}”?`)) return;

    pedirJson(`/panel/categorias/${c.id}`, 'DELETE')
      .then(d => {
        CATS.splice(CATS.indexOf(c), 1);
        pintarCategorias(); refrescarSelectorCategorias();
        avisar(d.mensaje);
      })
      .catch(err => avisar(err.message, true));
    return;
  }

  // borrar grupo
  const borrarGrupo = e.target.closest('.gr-del');
  if (borrarGrupo){
    const g = GRUPOS.find(x => x.id == borrarGrupo.closest('.grupo-bloque').dataset.grupo);
    if (!confirm(`¿Eliminar el grupo “${g.nombre}”?`)) return;

    pedirJson(`/panel/grupos/${g.id}`, 'DELETE')
      .then(d => { GRUPOS.splice(GRUPOS.indexOf(g), 1); pintarCategorias(); avisar(d.mensaje); })
      .catch(err => avisar(err.message, true));
  }
});

/* ---------- reordenar secciones arrastrando ---------- */
let arrastrada = null;

$('#listaCat').addEventListener('dragstart', e => {
  const row = e.target.closest('.cat-row');
  if (!row) return;
  // No arrastrar cuando lo que se quiere es escribir en el nombre.
  if (e.target.matches('input')){ e.preventDefault(); return; }
  arrastrada = +row.dataset.id;
  e.dataTransfer.effectAllowed = 'move';
});

$('#listaCat').addEventListener('dragover', e => {
  if (arrastrada !== null) e.preventDefault();
});

$('#listaCat').addEventListener('drop', e => {
  e.preventDefault();
  const destino = e.target.closest('.cat-row');
  if (!destino || arrastrada === null) return;

  const origen = CATS.find(c => c.id === arrastrada);
  const sobre = CATS.find(c => c.id == destino.dataset.id);
  arrastrada = null;
  if (!origen || !sobre || origen === sobre) return;

  // Soltarla sobre otro grupo la mueve de grupo, que es lo que se espera al
  // arrastrarla ahí.
  const cambiaDeGrupo = origen.grupo_id !== sobre.grupo_id;
  origen.grupo_id = sobre.grupo_id;

  CATS.splice(CATS.indexOf(origen), 1);
  CATS.splice(CATS.indexOf(sobre), 0, origen);
  pintarCategorias();

  const guardar = cambiaDeGrupo
    ? pedirJson(`/panel/categorias/${origen.id}`, 'PUT',
        { nombre: origen.nombre, grupo_id: origen.grupo_id })
    : Promise.resolve();

  guardar
    .then(() => pedirJson('/panel/categorias/orden', 'POST', { ids: CATS.map(c => c.id) }))
    .then(() => { avisar('Orden guardado'); pintarTabla(); })
    .catch(err => avisar(err.message, true));
});

/** El selector de categoría del cajón y el filtro de la tabla se rehacen
    cuando cambian las secciones, para no quedar desfasados. */
function refrescarSelectorCategorias(){
  $('#fCat').innerHTML = '<option value="todo">Todas las categorías</option>' +
    CATS.map(c => `<option value="${c.id}">${esc(c.nombre)}</option>`).join('');
}

/* ==========================================================
   Promociones — toggle activa + crear/editar/borrar
   ========================================================== */
const ETQ = {act:['est-act','Activa'], prog:['est-prog','Programada'], ven:['est-ven','Vencida']};

function pintarPromos(){
  $('#promoGrid').innerHTML = PROMOS.map(p => `
    <article class="pcard" data-id="${p.id}">
      <div class="cab ${p.img?'con-foto':''}">
        ${p.img ? `<img src="${esc(p.img)}" alt="">` : sinFoto}
        <span class="est ${ETQ[p.est][0]}">${ETQ[p.est][1]}</span>
      </div>
      <div class="cpo">
        <h3>${esc(p.t)}</h3>
        <p>${esc(p.d)}</p>
        <div class="fechas"><span>${esc(p.ini)} — ${esc(p.fin)}</span>
          <label class="sw"><input type="checkbox" class="promo-activa" ${p.activa?'checked':''}
            aria-label="Activar ${esc(p.t)}"><span class="pista"></span></label>
        </div>
        <div class="pie">
          <button class="btn promo-edit" style="flex:1;justify-content:center">
            <svg><use href="#i-lapiz"/></svg> Editar</button>
          <button class="ico-b b-del" aria-label="Eliminar promoción"><svg><use href="#i-bote"/></svg></button>
        </div>
      </div>
    </article>`).join('') || '<div class="vacio"><b>Sin promociones</b>Crea la primera con el botón de arriba.</div>';
}
pintarPromos();

$('#promoGrid').addEventListener('change', e => {
  if (!e.target.classList.contains('promo-activa')) return;
  const p = PROMOS.find(x => x.id == e.target.closest('.pcard').dataset.id);
  const cb = e.target, quiere = cb.checked;
  cb.disabled = true;
  fetch(`/panel/promociones/${p.id}/activa`, { method:'PATCH', headers: cab() })
    .then(r => { if (!r.ok) throw new Error(); return r.json(); })
    .then(d => { Object.assign(p, d.promocion); avisar(d.mensaje); pintarPromos(); })
    .catch(() => { cb.checked = !quiere; cb.disabled = false; avisar('No se pudo guardar', true); });
});

$('#promoGrid').addEventListener('click', e => {
  const card = e.target.closest('.pcard'); if (!card) return;
  const p = PROMOS.find(x => x.id == card.dataset.id);
  if (e.target.closest('.promo-edit')) abrirPromo(p);
  if (e.target.closest('.b-del')){
    if (!confirm(`¿Eliminar la promoción “${p.t}”?`)) return;
    fetch(`/panel/promociones/${p.id}`, { method:'DELETE', headers: cab() })
      .then(r => { if (!r.ok) throw new Error(); return r.json(); })
      .then(() => { PROMOS.splice(PROMOS.indexOf(p),1); avisar('Promoción eliminada'); pintarPromos(); $('#cntPromo').textContent = PROMOS.length; })
      .catch(() => avisar('No se pudo eliminar', true));
  }
});

function abrirPromo(p){
  modo = 'promo';
  editPromoId = p ? p.id : null;
  promoImagen = { file:null, recorte:null, quitar:false };
  $('#cjTit').textContent = editPromoId ? 'Editar promoción' : 'Nueva promoción';
  const d = p || { t:'', d:'', fija:false, activa:true, inicia:'', termina:'', img:null };
  $('#cajonCpo').innerHTML = `
    <div class="campo">
      <label>Imagen de la promoción</label>
      <input type="file" id="pf-img-input" accept="image/jpeg,image/png,image/webp" hidden>
      <div class="suelta" id="pf-suelta">
        ${d.img ? `<img src="${esc(d.img)}" alt="Imagen actual">Haz clic para cambiarla`
                : '<svg><use href="#i-subir"/></svg>Arrastra la imagen o haz clic para elegirla'}
        <br><small style="font-size:11.5px">Se recorta a banner · WebP</small>
      </div>
      ${d.img ? '<button type="button" class="btn btn-x" id="pf-img-quitar" style="margin-top:8px">Quitar imagen</button>' : ''}
      <p class="ayuda">Sin imagen, la tarjeta usa un fondo de color con el granito.</p>
    </div>
    <div class="campo"><label>Título</label>
      <input id="pf-titulo" value="${esc(d.t)}" placeholder="Ej. Martes de bisquet"></div>
    <div class="campo"><label>Descripción</label>
      <textarea id="pf-desc" placeholder="Qué incluye la promo">${esc(d.d)}</textarea></div>
    <div class="fila-sw">
      <div><b>Promoción fija</b><small>Sin fecha de vencimiento (ej. cada martes)</small></div>
      <label class="sw"><input id="pf-fija" type="checkbox" ${d.fija?'checked':''}><span class="pista"></span></label>
    </div>
    <div class="campo" id="pf-fechas" ${d.fija?'hidden':''} style="margin-top:12px">
      <label>Vigencia</label>
      <div class="dos">
        <div><input id="pf-inicia" type="date" value="${d.inicia||''}" aria-label="Inicia"></div>
        <div><input id="pf-fin" type="date" value="${d.termina||''}" aria-label="Termina"></div>
      </div>
    </div>
    <div class="fila-sw" style="margin-top:12px">
      <div><b>Activa</b><small>Se muestra en el menú cuando está vigente</small></div>
      <label class="sw"><input id="pf-activa" type="checkbox" ${d.activa?'checked':''}><span class="pista"></span></label>
    </div>`;
  $('#velo').classList.add('on');
  $('#cajon').classList.add('on');
}

function guardarPromo(){
  const payload = {
    titulo: $('#pf-titulo').value.trim(),
    descripcion: $('#pf-desc').value.trim() || null,
    fija: $('#pf-fija').checked,
    activa: $('#pf-activa').checked,
    inicia: $('#pf-inicia').value || null,
    termina: $('#pf-fin').value || null,
  };
  if (!payload.titulo){ avisar('El título es obligatorio', true); return; }
  if (!payload.fija && (!payload.inicia || !payload.termina)){ avisar('Una promo de temporada necesita fechas', true); return; }

  const btn = $('#guardar'); btn.disabled = true;
  const url = editPromoId ? `/panel/promociones/${editPromoId}` : '/panel/promociones';
  const method = editPromoId ? 'PUT' : 'POST';
  const imagen = promoImagen;

  fetch(url, { method, headers: cab({ 'Content-Type':'application/json' }), body: JSON.stringify(payload) })
    .then(async r => {
      if (r.status === 422){ const e = await r.json(); throw new Error(Object.values(e.errors)[0][0]); }
      if (!r.ok) throw new Error('No se pudo guardar');
      return r.json();
    })
    .then(async d => {
      let promo = d.promocion;
      let aviso = d.mensaje;
      let error = false;

      // La imagen se sube cuando la promoción ya tiene id (igual que la foto
      // de un producto). Si falla, la promoción ya quedó guardada.
      if (imagen.file){
        try { promo = await subirImagenPromo(promo.id, imagen.file, imagen.recorte); }
        catch (e) { aviso = `Promoción guardada, pero la imagen no: ${e.message}`; error = true; }
      } else if (imagen.quitar){
        try { promo = await quitarImagenPromo(promo.id); }
        catch (e) { aviso = `Promoción guardada, pero la imagen sigue ahí: ${e.message}`; error = true; }
      }

      const i = PROMOS.findIndex(x => x.id === promo.id);
      if (i >= 0) PROMOS[i] = promo; else PROMOS.push(promo);
      avisar(aviso, error); cerrarCajon(); pintarPromos(); $('#cntPromo').textContent = PROMOS.length;
    })
    .catch(err => avisar(err.message || 'No se pudo guardar', true))
    .finally(() => { btn.disabled = false; });
}

function subirImagenPromo(id, file, recorte){
  const fd = new FormData();
  fd.append('imagen', file);
  return fetch(`/panel/promociones/${id}/imagen`, { method:'POST', headers: cab(), body: conRecorte(fd, recorte) })
    .then(respuestaSubida)
    .then(d => d.promocion);
}

function quitarImagenPromo(id){
  return fetch(`/panel/promociones/${id}/imagen`, { method:'DELETE', headers: cab() })
    .then(respuestaSubida)
    .then(d => d.promocion);
}

/* ==========================================================
   Información (ajustes) — guardar datos del negocio
   ========================================================== */
function guardarInfo(){
  const val = id => { const el = $(id); return el ? el.value.trim() : null; };
  const payload = {
    nombre: val('#a-nombre'), frase: val('#a-frase'), direccion: val('#a-direccion'),
    maps: val('#a-maps'), whatsapp: val('#a-whatsapp'), wa_lada: val('#a-wa_lada'),
    wa_msg: val('#a-wa_msg'), social: val('#a-social'), nota_pie: val('#a-nota_pie'),
    color_principal: $('#a-color_principal').value, color_acento: $('#a-color_acento').value,
    color_ingr: $('#a-color_ingr').value, color_fondo: $('#a-color_fondo').value,
    tema: val('#a-tema'), tipografia: val('#a-tipografia'), forma: val('#a-forma'),
  };
  const btn = $('#guardarInfo'); if (btn) btn.disabled = true;

  const json = cuerpo => ({ headers: cab({ 'Content-Type':'application/json' }), body: JSON.stringify(cuerpo) });
  const pedir = (url, method, cuerpo) =>
    fetch(url, { method, ...json(cuerpo) }).then(async r => {
      if (r.status === 422){ const e = await r.json(); throw new Error(Object.values(e.errors)[0][0]); }
      if (!r.ok) throw new Error('No se pudo guardar');
      return r.json();
    });

  // Un solo botón guarda los datos del negocio y el horario de la semana.
  Promise.all([
    pedir('/panel/ajustes', 'PUT', payload),
    pedir('/panel/horarios', 'PUT', { horarios: leerHorarios() }),
  ])
    .then(([, h]) => {
      $('#resumenH').innerHTML = h.resumen
        .map(([d, r]) => `<div><span>${esc(d)}</span><b>${esc(r)}</b></div>`).join('');
      aplicarMarcaAlPanel();   // el panel adopta los colores recién guardados
      avisar('Información y horarios guardados');
    })
    .catch(err => avisar(err.message || 'No se pudo guardar', true))
    .finally(() => { if (btn) btn.disabled = false; });
}

/* Vista previa del WhatsApp: el dueño ve el enlace exacto que abrirá el
   cliente, en vez de enterarse de que no funciona cuando ya está impreso el QR.
   Réplica de App\Support\Whatsapp::numero(). */
(function(){
  const numero = $('#a-whatsapp'), lada = $('#a-wa_lada'), previa = $('#waPrevia');
  if (!numero || !lada || !previa) return;

  function normalizar(){
    const l = (lada.value.replace(/\D/g,'') || '52');
    const n = numero.value.replace(/\D/g,'');
    if (!n) return '';
    return (n.startsWith(l) && n.length > 10) ? n : l + n.replace(/^0+/, '');
  }

  function pintar(){
    const wa = normalizar();
    const ok = wa.length >= 11 && wa.length <= 15;
    previa.className = 'wa-previa ' + (wa ? (ok ? 'ok' : 'mal') : '');
    previa.textContent = !wa ? 'Sin número, el botón de pedidos no aparece en el menú.'
      : ok ? `El botón abrirá: wa.me/${wa}`
           : `Faltan dígitos: wa.me/${wa} no va a abrir. Son 10 dígitos más la lada.`;
  }

  numero.addEventListener('input', pintar);
  lada.addEventListener('input', pintar);
  pintar();
})();

/* ==========================================================
   Identidad visual
   Paletas de un clic y vista previa en vivo: el dueño ve su
   marca aplicada al menú antes de guardar, no después.
   ========================================================== */
(function(){
  const previa = $('#previa');
  if (!previa) return;

  const campos = {
    marca:  $('#a-color_principal'), acento: $('#a-color_acento'),
    realce: $('#a-color_ingr'),      base:   $('#a-color_fondo'),
  };
  const selTipo = $('#a-tipografia'), selForma = $('#a-forma'), selTema = $('#a-tema');

  function pintarPrevia(){
    const v = previa.style;
    v.setProperty('--pv-marca',  campos.marca.value);
    v.setProperty('--pv-acento', campos.acento.value);
    v.setProperty('--pv-realce', campos.realce.value);
    v.setProperty('--pv-base',   campos.base.value);
    v.setProperty('--pv-acento-txt', contraste(campos.acento.value));
    v.setProperty('--pv-marca-txt',  contraste(campos.marca.value));

    const f = TEMA.fuentes[selTipo.value];
    if (f){
      v.setProperty('--pv-titulo', f.titulo);
      v.setProperty('--pv-texto-f', f.texto);
      v.setProperty('--pv-italica', f.italica);
      v.setProperty('--pv-peso', f.peso);
    }
    const forma = TEMA.formas[selForma.value];
    if (forma){
      v.setProperty('--pv-r', forma.r);
      v.setProperty('--pv-pill', forma.pill);
    }

    // «Automático» sigue al sistema, así que la previa muestra lo que vería
    // ahora mismo el cliente con este teléfono.
    previa.dataset.tema = selTema.value === 'auto'
      ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'oscuro' : 'claro')
      : selTema.value;

    const pista = (sel, destino) => {
      const el = $(destino), texto = sel.selectedOptions[0]?.dataset.pista;
      if (el && texto) el.textContent = texto;
    };
    pista(selTipo, '#pistaTipografia');
    pista(selForma, '#pistaForma');
    pista(selTema, '#pistaTema');
  }

  Object.values(campos).forEach(c => c.addEventListener('input', pintarPrevia));
  [selTipo, selForma, selTema].forEach(s => s.addEventListener('change', pintarPrevia));

  // El nombre alimenta el sello, así que la previa lo sigue mientras se escribe.
  $('#a-nombre')?.addEventListener('input', e => {
    const nombre = e.target.value.trim() || 'Tu cafetería';
    $('#pvNombre').textContent = nombre;
    const iniciales = monograma(nombre);
    if (!$('#pvSello').querySelector('img')) $('#pvSello').textContent = iniciales;
    $('#pvFoto').textContent = iniciales;
  });

  // Las paletas solo rellenan los selectores de color: se guardan como cualquier
  // otro cambio, con el botón de siempre.
  $('#paletas')?.addEventListener('click', e => {
    const boton = e.target.closest('.paleta');
    if (!boton) return;
    const [principal, acento, realce, fondo] = boton.dataset.colores.split(',');
    campos.marca.value = principal; campos.acento.value = acento;
    campos.realce.value = realce;   campos.base.value = fondo;
    pintarPrevia();
  });

  pintarPrevia();
})();

/* Logo del negocio: se sube al instante al elegir/arrastrar */
(function(){
  const zona = $('#a-logo-zona'), input = $('#a-logo-input');
  if (!zona || !input) return;
  zona.addEventListener('click', () => input.click());
  input.addEventListener('change', () => { if (input.files[0]) subirLogo(input.files[0]); });
  zona.addEventListener('dragover', e => e.preventDefault());
  zona.addEventListener('drop', e => { e.preventDefault(); if (e.dataTransfer.files[0]) subirLogo(e.dataTransfer.files[0]); });

  async function subirLogo(file){
    // El sello del menú es un círculo, así que el encuadre es cuadrado.
    const elegido = await encuadrar(file, {
      aspecto: 1,
      titulo: 'Encuadra el logotipo',
      ayuda: 'En el menú se muestra dentro de un círculo: deja el centro despejado.',
      limiteBytes: MAX_SUBIDA,
    });
    if (!elegido) return;

    const fd = new FormData();
    fd.append('logo', elegido.archivo);
    avisar('Subiendo logo…');
    fetch('/panel/ajustes/logo', { method:'POST', headers: cab(), body: conRecorte(fd, elegido.recorte) })
      .then(respuestaSubida)
      .then(d => {
        zona.innerHTML = `<img src="${d.url}" alt="Logo" style="max-height:90px;margin:0 auto 8px;display:block">
          Haz clic para cambiar el logo<br>
          <small style="font-size:11.5px">PNG con fondo transparente, mínimo 400×400</small>`;
        // El sello de la vista previa deja de ser las iniciales.
        const sello = $('#pvSello');
        if (sello) sello.innerHTML = `<img src="${d.url}" alt="">`;
        avisar(d.mensaje);
      })
      .catch(() => avisar('No se pudo subir el logo', true));
  }
})();

/* ==========================================================
   Horarios de la semana
   Se guardan con el botón “Guardar información”, junto al resto
   de los datos del negocio.
   ========================================================== */
function pintarHorarios(){
  $('#horarios').innerHTML = DIAS.map(d => `
    <div class="horario ${d.cerrado?'off':''}" data-dia="${d.dia}">
      <span>${esc(d.nombre)}</span>
      <input type="time" class="h-abre" value="${d.abre}" aria-label="Apertura ${esc(d.nombre)}" ${d.cerrado?'disabled':''}>
      <input type="time" class="h-cierra" value="${d.cierra}" aria-label="Cierre ${esc(d.nombre)}" ${d.cerrado?'disabled':''}>
      <label class="sw" title="${d.cerrado?'Día de descanso':'Abierto'}">
        <input type="checkbox" class="h-abierto" ${d.cerrado?'':'checked'}
          aria-label="¿Abre el ${esc(d.nombre)}?"><span class="pista"></span>
      </label>
    </div>`).join('');
}
pintarHorarios();

// Apagar un día lo marca como descanso y bloquea sus horas.
$('#horarios').addEventListener('change', e => {
  if (!e.target.classList.contains('h-abierto')) return;
  const fila = e.target.closest('.horario');
  const d = DIAS.find(x => x.dia == fila.dataset.dia);
  d.cerrado = !e.target.checked;
  pintarHorarios();
});

function leerHorarios(){
  return $$('#horarios .horario').map(fila => {
    const cerrado = !fila.querySelector('.h-abierto').checked;
    return {
      dia: +fila.dataset.dia,
      cerrado,
      abre:   cerrado ? null : fila.querySelector('.h-abre').value,
      cierra: cerrado ? null : fila.querySelector('.h-cierra').value,
    };
  });
}

/* ---------- Días festivos y horarios especiales ---------- */
function pintarEspeciales(){
  const caja = $('#especiales');
  if (!ESPECIALES.length){
    caja.innerHTML = `<p class="ayuda" style="margin-bottom:14px">
      Todavía no hay ninguna fecha especial.</p>`;
    return;
  }
  caja.innerHTML = ESPECIALES.map(d => `
    <div class="esp-row ${d.pasado?'pasado':''}" data-id="${d.id}">
      <div>
        <b>${esc(d.motivo)}</b>
        <small>${esc(d.larga)} · ${esc(d.rango)}</small>
      </div>
      <button class="ico-b b-del-esp" aria-label="Quitar ${esc(d.motivo)}"><svg><use href="#i-bote"/></svg></button>
    </div>`).join('');
}
pintarEspeciales();

$('#esp-cerrado').addEventListener('change', e => { $('#esp-horas').hidden = e.target.checked; });

$('#esp-add').addEventListener('click', () => {
  const cerrado = $('#esp-cerrado').checked;
  const payload = {
    fecha:   $('#esp-fecha').value,
    motivo:  $('#esp-motivo').value.trim(),
    cerrado,
    abre:    cerrado ? null : $('#esp-abre').value,
    cierra:  cerrado ? null : $('#esp-cierra').value,
  };
  if (!payload.fecha){ avisar('Elige la fecha', true); return; }
  if (!payload.motivo){ avisar('Escribe el motivo (ej. Navidad)', true); return; }

  const btn = $('#esp-add'); btn.disabled = true;
  fetch('/panel/horarios/especiales', {
    method:'POST', headers: cab({ 'Content-Type':'application/json' }), body: JSON.stringify(payload),
  })
    .then(async r => {
      if (r.status === 422){ const e = await r.json(); throw new Error(Object.values(e.errors)[0][0]); }
      if (!r.ok) throw new Error('No se pudo guardar');
      return r.json();
    })
    .then(d => {
      // La fecha es única: si ya existía, se reemplaza en vez de duplicarse.
      const i = ESPECIALES.findIndex(x => x.fecha === d.dia.fecha);
      if (i >= 0) ESPECIALES[i] = d.dia; else ESPECIALES.push(d.dia);
      ESPECIALES.sort((a,b) => a.fecha < b.fecha ? -1 : 1);
      pintarEspeciales();
      $('#esp-motivo').value = '';
      avisar(d.mensaje);
    })
    .catch(err => avisar(err.message || 'No se pudo guardar', true))
    .finally(() => { btn.disabled = false; });
});

$('#especiales').addEventListener('click', e => {
  const fila = e.target.closest('.esp-row'); if (!fila || !e.target.closest('.b-del-esp')) return;
  const d = ESPECIALES.find(x => x.id == fila.dataset.id);
  if (!confirm(`¿Quitar “${d.motivo}” del calendario?`)) return;
  fetch(`/panel/horarios/especiales/${d.id}`, { method:'DELETE', headers: cab() })
    .then(r => { if (!r.ok) throw new Error(); return r.json(); })
    .then(() => { ESPECIALES.splice(ESPECIALES.indexOf(d),1); pintarEspeciales(); avisar('Día especial eliminado'); })
    .catch(() => avisar('No se pudo eliminar', true));
});

/* arranque */
$('#tAcc').innerHTML = ACCIONES.prod;
pintarTabla();
