/* ==========================================================
   Panel · La tierra del café
   Diseño adaptado del mockup. Los datos vienen de MySQL vía
   Blade (window.__PANEL) y las acciones de escritura pegan a
   endpoints reales de Laravel.
   ========================================================== */
const D = window.__PANEL;
const CATS  = D.CATS;
const PROMOS = D.PROMOS;
const DIAS  = D.DIAS;
const CSRF  = D.csrf;
const BASE  = D.base;               // /panel/productos
const P = D.P.map(x => ({ sel: false, ...x }));

/* ---------- utilidades ---------- */
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];
const bean = '<svg><use href="#bean"/></svg>';

function tinte(t){ let h=0; for(const ch of t) h=(h*31+ch.charCodeAt(0))%360;
  return `hsl(${24+(h%26)} 32% ${85+h%6}%)`; }

function avisar(msg, err=false){
  $('#avisoTxt').textContent = msg;
  const a = $('#aviso');
  a.classList.toggle('err', err);
  a.classList.add('on');
  clearTimeout(window._t); window._t = setTimeout(()=>a.classList.remove('on'), 2400);
}

const cab = extra => ({ 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', ...extra });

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
  cat:'<button class="btn btn-1"><svg><use href="#i-mas"/></svg> Nueva categoría</button>',
  promo:'<button class="btn btn-1"><svg><use href="#i-mas"/></svg> Nueva promoción</button>',
  info:'<button class="btn btn-1"><svg><use href="#i-ok"/></svg> Guardar información</button>',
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
  CATS.map(c => `<option>${c}</option>`).join('');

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
  if (it.pv) return it.pv.map(([e,p]) => `<span class="par">${e} <b>$${p}</b></span>`).join('');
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
        <td><input type="checkbox" class="chk fila-chk" ${it.sel?'checked':''} aria-label="Seleccionar ${it.n}"></td>
        <td>
          <div class="celda-prod">
            <div class="miniF" style="background:${tinte(it.n)}">${bean}</div>
            <div>
              <div class="p-nom">${it.n}</div>
              ${it.ing?`<div class="p-sub">${it.ing}</div>`:
                it.op?`<div class="p-sub">${it.op.length} opciones</div>`:''}
            </div>
          </div>
        </td>
        <td><span class="pill">${it.s}</span></td>
        <td class="precio-cel">${precioCel(it)}</td>
        <td>${it.c?`<span class="granito" title="Contiene café">${bean}</span>`:'<span style="color:var(--linea)">—</span>'}</td>
        <td>
          <label class="sw">
            <input type="checkbox" class="sw-disp" ${it.out?'':'checked'} aria-label="Disponibilidad de ${it.n}">
            <span class="pista"></span>
            <span class="txt">${it.out?'Agotado':'Disponible'}</span>
          </label>
        </td>
        <td class="col-acc">
          <button class="ico-b b-edit" aria-label="Editar ${it.n}"><svg><use href="#i-lapiz"/></svg></button>
          <button class="ico-b b-del" aria-label="Eliminar ${it.n}"><svg><use href="#i-bote"/></svg></button>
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
  const vis = lista.length;
  $('#chkAll').checked = vis > 0 && lista.every(x=>x.sel);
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

  // ---- Toggle de disponibilidad: pega al endpoint real, con rollback ----
  if (e.target.classList.contains('sw-disp')){
    const cb = e.target;
    const quiereDisp = cb.checked;         // estado que el usuario acaba de elegir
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
   Cajón de edición (UI). El guardado real (variantes y grupos
   de opciones) se conecta en la siguiente fase del CRUD.
   ========================================================== */
function abrirCajon(it){
  const nuevo = !it;
  it = it || {n:'',s:CATS[0],p:'',ing:'',op:[]};
  $('#cjTit').textContent = nuevo ? 'Nuevo producto' : 'Editar producto';
  const tipo = it.pv ? (it.pv[0][0] === 'Crepa' ? 'formato' : 'temp') : 'uni';

  $('#cajonCpo').innerHTML = `
    <div class="campo">
      <label>Foto del producto</label>
      <div class="suelta"><svg><use href="#i-subir"/></svg>
        Arrastra la foto o haz clic para elegirla<br>
        <small style="font-size:11.5px">Se optimiza y recorta sola a 800 px</small></div>
    </div>
    <div class="campo"><label>Nombre</label><input value="${it.n}" placeholder="Ej. Capuchino Cremoso"></div>
    <div class="campo"><label>Categoría</label>
      <select>${CATS.map(c=>`<option ${c===it.s?'selected':''}>${c}</option>`).join('')}</select></div>
    <div class="campo"><label>Ingredientes o descripción</label>
      <textarea placeholder="Se muestra en rojo debajo del nombre">${it.ing||''}</textarea></div>

    <div class="campo">
      <label>Tipo de precio</label>
      <div class="tabs-p">
        <button class="tab-p ${tipo==='uni'?'on':''}">Precio único</button>
        <button class="tab-p ${tipo==='temp'?'on':''}">Caliente / Frío</button>
        <button class="tab-p ${tipo==='formato'?'on':''}">Crepa / Waffle</button>
      </div>
      ${it.pv ? `<div class="dos">
          ${it.pv.map(([e,p])=>`<div><label style="font-size:12px;color:var(--tenue)">${e}</label>
            <input type="number" value="${p}"></div>`).join('')}
        </div>` :
        `<input type="number" value="${it.p}" placeholder="0">`}
      <p class="ayuda">Cada variante se puede agotar por separado en el menú.</p>
    </div>

    <div class="campo">
      <label>Grupo de opciones</label>
      <div class="op-chips">
        ${(it.op||[]).map(o=>`<span class="op-chip">${o}<button aria-label="Quitar ${o}">×</button></span>`).join('')}
        <span class="op-chip" style="border-style:dashed;color:var(--tenue)">+ Agregar opción</span>
      </div>
      <p class="ayuda">El cliente elige una de estas al hacer el pedido. Déjalo vacío si no aplica.</p>
    </div>

    <div style="margin-top:20px;padding-top:6px;border-top:1px solid var(--linea-2)">
      <div class="fila-sw">
        <div><b>Disponible</b><small>Si lo apagas aparece “Agotado” en el menú</small></div>
        <label class="sw"><input type="checkbox" ${it.out?'':'checked'}><span class="pista"></span></label>
      </div>
      <div class="fila-sw">
        <div><b>Contiene café</b><small>Le pone el granito y lo oculta del filtro “sin cafeína”</small></div>
        <label class="sw"><input type="checkbox" ${it.c?'checked':''}><span class="pista"></span></label>
      </div>
      <div class="fila-sw">
        <div><b>Destacado</b><small>Aparece primero dentro de su categoría</small></div>
        <label class="sw"><input type="checkbox" ${it.destacado?'checked':''}><span class="pista"></span></label>
      </div>
    </div>

    <div class="nota-cajon">
      El formulario ya muestra los datos reales. El <b>guardado</b> de precios, variantes y
      grupos de opciones se conecta en la siguiente fase del CRUD.
    </div>`;
  $('#velo').classList.add('on');
  $('#cajon').classList.add('on');
}
function cerrarCajon(){ $('#velo').classList.remove('on'); $('#cajon').classList.remove('on'); }
$('#velo').addEventListener('click', cerrarCajon);
$('#cerrarCajon').addEventListener('click', cerrarCajon);
$('#cancelar').addEventListener('click', cerrarCajon);
$('#guardar').addEventListener('click', () => { cerrarCajon(); avisar('Edición aún no persistente (próxima fase)'); });
document.addEventListener('keydown', e => e.key === 'Escape' && cerrarCajon());
$('#tAcc').addEventListener('click', e => { if (e.target.closest('#nuevo')) abrirCajon(null); });
$('#cajonCpo').addEventListener('click', e => {
  const t = e.target.closest('.tab-p'); if (!t) return;
  t.parentElement.querySelectorAll('.tab-p').forEach(x=>x.classList.remove('on'));
  t.classList.add('on');
});

/* ==========================================================
   Categorías
   ========================================================== */
$('#listaCat').innerHTML = CATS.map(c => `
  <div style="display:flex;align-items:center;gap:12px;padding:11px 0;
    border-bottom:1px solid var(--linea-2)">
    <span style="color:var(--linea);cursor:grab;font-size:15px" aria-hidden="true">⣿</span>
    <span style="flex:1;font-size:14px">${c}</span>
    <span class="pill">${P.filter(p=>p.s===c).length} prod.</span>
    <label class="sw"><input type="checkbox" checked><span class="pista"></span></label>
  </div>`).join('');

/* ==========================================================
   Promociones
   ========================================================== */
const ETQ = {act:['est-act','Activa'], prog:['est-prog','Programada'], ven:['est-ven','Vencida']};
$('#promoGrid').innerHTML = PROMOS.map(p => `
  <article class="pcard">
    <div class="cab" style="background:${tinte(p.t)}">
      <span class="est ${ETQ[p.est][0]}">${ETQ[p.est][1]}</span>${bean}
    </div>
    <div class="cpo">
      <h3>${p.t}</h3>
      <p>${p.d}</p>
      <div class="fechas"><span>${p.ini} — ${p.fin}</span>
        <label class="sw"><input type="checkbox" ${p.est==='act'?'checked':''}><span class="pista"></span></label>
      </div>
      <div class="pie">
        <button class="btn" style="flex:1;justify-content:center">
          <svg><use href="#i-lapiz"/></svg> Editar</button>
        <button class="ico-b b-del" aria-label="Eliminar promoción"><svg><use href="#i-bote"/></svg></button>
      </div>
    </div>
  </article>`).join('') || '<div class="vacio"><b>Sin promociones</b>Crea la primera con el botón de arriba.</div>';

/* ==========================================================
   Horarios
   ========================================================== */
$('#horarios').innerHTML = DIAS.map(([d,a,b]) => `
  <div class="horario">
    <span>${d}</span>
    <input type="time" value="${a}" aria-label="Apertura ${d}">
    <input type="time" value="${b}" aria-label="Cierre ${d}">
  </div>`).join('');

/* arranque */
$('#tAcc').innerHTML = ACCIONES.prod;
pintarTabla();
