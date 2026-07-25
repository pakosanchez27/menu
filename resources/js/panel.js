/* ==========================================================
   Panel · La tierra del café
   Diseño adaptado del mockup. Datos desde MySQL (window.__PANEL)
   y acciones de escritura contra endpoints reales de Laravel.
   ========================================================== */
import { encuadrar } from './recorte.js';

const D = window.__PANEL;
const CATS   = D.CATS;        // [{id, nombre}, ...]
const PROMOS = D.PROMOS;
const DIAS   = D.DIAS;         // [{dia, nombre, abre, cierra, cerrado}, ...]
const ESPECIALES = D.ESPECIALES;
const CSRF   = D.csrf;
const BASE   = D.base;        // /panel/productos
const P = D.P.map(x => ({ sel: false, ...x }));

/* ---------- utilidades ---------- */
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];
const bean = '<svg><use href="#bean"/></svg>';
const esc = s => String(s ?? '')
  .replace(/&/g, '&amp;').replace(/"/g, '&quot;')
  .replace(/</g, '&lt;').replace(/>/g, '&gt;');

function tinte(t){ let h=0; for(const ch of t) h=(h*31+ch.charCodeAt(0))%360;
  return `hsl(${24+(h%26)} 32% ${85+h%6}%)`; }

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
  cat:['Categorías','Ordena y oculta secciones del menú'],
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
  $('#sb').classList.remove('abierta');
  window.scrollTo({top:0});
}
$$('.sb-b').forEach(b => b.dataset.v && b.addEventListener('click', () => irA(b.dataset.v)));
$('#hamb').addEventListener('click', () => $('#sb').classList.toggle('abierta'));

/* ==========================================================
   Tabla de productos
   ========================================================== */
$('#fCat').innerHTML = '<option value="todo">Todas las categorías</option>' +
  CATS.map(c => `<option>${esc(c.nombre)}</option>`).join('');

function filtrados(){
  const q = $('#q').value.trim().toLowerCase();
  const cat = $('#fCat').value, est = $('#fEst').value;
  return P.filter(it => {
    if (cat !== 'todo' && it.s !== cat) return false;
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
            <div class="miniF" style="background:${tinte(it.n)}">${it.thumb ? `<img src="${it.thumb}" alt="" loading="lazy">` : bean}</div>
            <div>
              <div class="p-nom">${esc(it.n)}</div>
              ${it.ing?`<div class="p-sub">${esc(it.ing)}</div>`:
                it.op?`<div class="p-sub">${it.op.length} opciones</div>`:''}
            </div>
          </div>
        </td>
        <td><span class="pill">${esc(it.s)}</span></td>
        <td class="precio-cel">${precioCel(it)}</td>
        <td>${it.c?`<span class="granito" title="Contiene café">${bean}</span>`:'<span style="color:var(--linea)">—</span>'}</td>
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

function estadoDesde(f){
  const variantes = f?.variantes ?? [];
  let tipo = 'uni';
  const precios = { uni:'', Caliente:'', 'Frío':'', Crepa:'', Waffle:'' };

  if (variantes.length === 1 && variantes[0].etiqueta === '') {
    tipo = 'uni'; precios.uni = variantes[0].precio;
  } else if (variantes.some(v => v.etiqueta === 'Crepa' || v.etiqueta === 'Waffle')) {
    tipo = 'formato'; variantes.forEach(v => precios[v.etiqueta] = v.precio);
  } else if (variantes.length) {
    tipo = 'temp'; variantes.forEach(v => precios[v.etiqueta] = v.precio);
  }

  const g = f?.grupo_opcion;
  return {
    nombre: f?.nombre ?? '',
    categoria_id: f?.categoria_id ?? (CATS[0] && CATS[0].id),
    ing: f?.ingredientes ?? '',
    thumb: f?.thumb ?? null,
    fotoFile: null,
    recorte: null,
    tipo, precios,
    op: {
      titulo: g?.titulo ?? 'Elige una opción',
      min: g?.min ?? 1,
      max: g?.max ?? 1,
      items: (g?.opciones ?? []).map(o => o.nombre),
    },
    flags: {
      disp: f ? f.disponible : true,
      cafe: f ? f.contiene_cafe : false,
      dest: f ? f.destacado : false,
    },
  };
}

function htmlPrecios(st){
  if (st.tipo === 'uni'){
    return `<input type="number" min="0" step="0.5" class="f-precio" data-et="" value="${esc(st.precios.uni)}" placeholder="0">`;
  }
  const par = st.tipo === 'temp' ? ['Caliente','Frío'] : ['Crepa','Waffle'];
  return `<div class="dos">${par.map(et => `
    <div><label style="font-size:12px;color:var(--tenue)">${et}</label>
      <input type="number" min="0" step="0.5" class="f-precio" data-et="${et}" value="${esc(st.precios[et])}" placeholder="0"></div>`).join('')}</div>`;
}

function htmlChips(st){
  return st.op.items.map((o,i) =>
    `<span class="op-chip">${esc(o)}<button type="button" class="op-quitar" data-i="${i}" aria-label="Quitar ${esc(o)}">×</button></span>`
  ).join('') +
  `<span class="op-chip" style="border-style:dashed;padding:0">
     <input id="f-op-nueva" placeholder="+ opción" style="border:none;background:none;width:96px;min-height:0;padding:5px 10px">
   </span>`;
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
      <label>Tipo de precio</label>
      <div class="tabs-p">
        <button type="button" class="tab-p ${st.tipo==='uni'?'on':''}" data-tipo="uni">Precio único</button>
        <button type="button" class="tab-p ${st.tipo==='temp'?'on':''}" data-tipo="temp">Caliente / Frío</button>
        <button type="button" class="tab-p ${st.tipo==='formato'?'on':''}" data-tipo="formato">Crepa / Waffle</button>
      </div>
      <div id="f-precios">${htmlPrecios(st)}</div>
      <p class="ayuda">Deja en blanco una variante si ese formato no aplica.</p>
    </div>

    <div class="campo">
      <label>Grupo de opciones</label>
      <div class="dos" style="margin-bottom:8px">
        <div><label style="font-size:12px;color:var(--tenue)">Título</label>
          <input id="f-op-tit" value="${esc(st.op.titulo)}"></div>
        <div class="dos">
          <div><label style="font-size:12px;color:var(--tenue)">Mín</label>
            <input id="f-op-min" type="number" min="0" max="20" value="${st.op.min}"></div>
          <div><label style="font-size:12px;color:var(--tenue)">Máx</label>
            <input id="f-op-max" type="number" min="1" max="20" value="${st.op.max}"></div>
        </div>
      </div>
      <div class="op-chips" id="f-chips">${htmlChips(st)}</div>
      <p class="ayuda">Escribe una opción y pulsa Enter. Sin opciones, deja la lista vacía.</p>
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

  // cambiar tipo de precio (preservando lo capturado)
  const tab = e.target.closest('.tab-p');
  if (tab){
    $$('#f-precios .f-precio').forEach(inp => form.precios[inp.dataset.et || 'uni'] = inp.value);
    form.tipo = tab.dataset.tipo;
    $$('.tab-p').forEach(x => x.classList.toggle('on', x === tab));
    $('#f-precios').innerHTML = htmlPrecios(form);
    return;
  }
  // quitar opción
  const quitar = e.target.closest('.op-quitar');
  if (quitar){
    form.op.items.splice(+quitar.dataset.i, 1);
    $('#f-chips').innerHTML = htmlChips(form);
  }
});
// agregar opción con Enter
$('#cajonCpo').addEventListener('keydown', e => {
  if (e.target.id === 'f-op-nueva' && e.key === 'Enter'){
    e.preventDefault();
    const v = e.target.value.trim();
    if (v){ form.op.items.push(v); $('#f-chips').innerHTML = htmlChips(form); $('#f-op-nueva').focus(); }
  }
});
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
  const variantes = [];
  $$('#f-precios .f-precio').forEach(inp => {
    const val = inp.value.trim();
    if (val !== '') variantes.push({ etiqueta: inp.dataset.et, precio: parseFloat(val) });
  });

  const grupos_opcion = form.op.items.length ? [{
    titulo: ($('#f-op-tit').value.trim() || 'Elige una opción'),
    min: parseInt($('#f-op-min').value, 10) || 0,
    max: parseInt($('#f-op-max').value, 10) || 1,
    opciones: form.op.items.map(n => ({ nombre: n, precio_extra: 0 })),
  }] : [];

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
  if (payload.grupos_opcion.length && payload.grupos_opcion[0].max < payload.grupos_opcion[0].min) {
    avisar('El máximo de opciones no puede ser menor que el mínimo', true); return;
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
   Categorías — toggle de visible + reordenar (arrastrando)
   ========================================================== */
function pintarCategorias(){
  $('#listaCat').innerHTML = CATS.map((c, i) => `
    <div class="cat-row" draggable="true" data-id="${c.id}" data-i="${i}"
      style="display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--linea-2)">
      <span style="color:var(--linea);cursor:grab;font-size:15px" aria-hidden="true">⣿</span>
      <span style="flex:1;font-size:14px">${esc(c.nombre)}</span>
      <span class="pill">${P.filter(p=>p.s===c.nombre).length} prod.</span>
      <label class="sw"><input type="checkbox" class="cat-vis" ${c.visible?'checked':''}
        aria-label="Visibilidad de ${esc(c.nombre)}"><span class="pista"></span></label>
    </div>`).join('');
}
pintarCategorias();

$('#listaCat').addEventListener('change', e => {
  if (!e.target.classList.contains('cat-vis')) return;
  const c = CATS.find(x => x.id == e.target.closest('.cat-row').dataset.id);
  const cb = e.target, quiere = cb.checked;
  cb.disabled = true;
  fetch(`/panel/categorias/${c.id}/visibilidad`, { method:'PATCH', headers: cab() })
    .then(r => { if (!r.ok) throw new Error(); return r.json(); })
    .then(d => { c.visible = d.visible; avisar(d.mensaje); })
    .catch(() => { cb.checked = !quiere; avisar('No se pudo guardar', true); })
    .finally(() => { cb.disabled = false; });
});

let dragI = null;
$('#listaCat').addEventListener('dragstart', e => {
  const row = e.target.closest('.cat-row'); if (!row) return;
  dragI = +row.dataset.i; e.dataTransfer.effectAllowed = 'move';
});
$('#listaCat').addEventListener('dragover', e => e.preventDefault());
$('#listaCat').addEventListener('drop', e => {
  e.preventDefault();
  const row = e.target.closest('.cat-row');
  if (!row || dragI === null) return;
  const dropI = +row.dataset.i;
  if (dropI === dragI) { dragI = null; return; }
  const [movida] = CATS.splice(dragI, 1);
  CATS.splice(dropI, 0, movida);
  dragI = null;
  pintarCategorias();
  fetch('/panel/categorias/orden', {
    method:'POST', headers: cab({ 'Content-Type':'application/json' }),
    body: JSON.stringify({ ids: CATS.map(c => c.id) }),
  })
    .then(r => { if (!r.ok) throw new Error(); avisar('Orden guardado'); })
    .catch(() => avisar('No se pudo guardar el orden', true));
});

/* ==========================================================
   Promociones — toggle activa + crear/editar/borrar
   ========================================================== */
const ETQ = {act:['est-act','Activa'], prog:['est-prog','Programada'], ven:['est-ven','Vencida']};

function pintarPromos(){
  $('#promoGrid').innerHTML = PROMOS.map(p => `
    <article class="pcard" data-id="${p.id}">
      <div class="cab ${p.img?'con-foto':''}" style="background:${tinte(p.t)}">
        ${p.img ? `<img src="${esc(p.img)}" alt="">` : bean}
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
    wa_msg: val('#a-wa_msg'), social: val('#a-social'),
    color_principal: $('#a-color_principal').value, color_acento: $('#a-color_acento').value,
    color_ingr: $('#a-color_ingr').value, color_fondo: $('#a-color_fondo').value,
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
