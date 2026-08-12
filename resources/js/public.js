/* ============================================================
   Menú público
   El HTML se renderiza en el servidor (Blade). Aquí solo se
   filtra/oculta sobre el DOM ya presente — funciona incluso si
   este script no carga.
   ============================================================ */
const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];

let filtro = 'todo', sinCafe = false, texto = '';

function aplicar(){
  const t = texto.trim().toLowerCase();
  let algo = false;

  $$('.card').forEach(card => {
    const okG = filtro === 'todo' || card.dataset.grupo === filtro;
    const okC = !sinCafe || card.dataset.cafe === '0';
    const okT = !t || card.dataset.buscar.includes(t);
    const vis = okG && okC && okT;
    card.hidden = !vis;
    if (vis) algo = true;
  });

  // Oculta subcategorías y grupos que quedaron sin tarjetas visibles.
  $$('.sub').forEach(sub => {
    sub.hidden = ![...sub.querySelectorAll('.card')].some(c => !c.hidden);
  });
  $$('.grupo').forEach(g => {
    g.hidden = ![...g.querySelectorAll('.card')].some(c => !c.hidden);
  });

  $('#vacio').hidden = algo;
}

$('#chips').addEventListener('click', e => {
  const b = e.target.closest('.chip'); if (!b) return;
  $$('.chip').forEach(c => c.classList.remove('on'));
  b.classList.add('on');
  filtro = b.dataset.f;
  aplicar();
});

// Solo existe si algún producto lleva café: un menú sin cafeína no muestra
// el filtro, así que aquí no se da por hecho que el botón esté.
$('#btnCafe')?.addEventListener('click', function(){
  sinCafe = !sinCafe;
  this.classList.toggle('on', sinCafe);
  this.setAttribute('aria-pressed', sinCafe);
  aplicar();
});

$('#q').addEventListener('input', e => { texto = e.target.value; aplicar(); });

/* ============================================================
   Pedido por WhatsApp
   El cliente arma su pedido aquí y se envía como mensaje de
   texto: no hay pasarela de pago ni backend de pedidos. El
   carrito vive en localStorage para que no se pierda si se
   recarga la página o se cierra sin querer.
   ============================================================ */
const CFG = window.__MENU;

if (CFG) (function(){
  const LLAVE = 'pedido-v1';
  const pesos = n => '$' + Math.round(n).toLocaleString('es-MX');
  // Los nombres salen de la base de datos y se insertan con innerHTML.
  const esc = s => String(s ?? '')
    .replace(/&/g, '&amp;').replace(/"/g, '&quot;')
    .replace(/</g, '&lt;').replace(/>/g, '&gt;');

  /** @type {{k:string,n:string,et:string,pu:number,ops:string[],q:number}[]} */
  let pedido = [];
  try { pedido = JSON.parse(localStorage.getItem(LLAVE)) || []; } catch { pedido = []; }

  const guardar = () => {
    try { localStorage.setItem(LLAVE, JSON.stringify(pedido)); } catch { /* modo privado */ }
  };

  const total = () => pedido.reduce((s, it) => s + it.pu * it.q, 0);
  const piezas = () => pedido.reduce((s, it) => s + it.q, 0);

  /* ---------- elementos ---------- */
  const velo = document.getElementById('velo');
  const hoja = document.getElementById('hoja');
  const cajon = document.getElementById('pedido');
  const fab = document.getElementById('fab');

  function abrir(el){
    el.hidden = false; velo.hidden = false;
    requestAnimationFrame(() => { el.classList.add('on'); velo.classList.add('on'); });
    document.body.style.overflow = 'hidden';
  }
  function cerrar(){
    [hoja, cajon].forEach(el => el.classList.remove('on'));
    velo.classList.remove('on');
    document.body.style.overflow = '';
    setTimeout(() => {
      if (!hoja.classList.contains('on')) hoja.hidden = true;
      if (!cajon.classList.contains('on')) cajon.hidden = true;
      if (!velo.classList.contains('on')) velo.hidden = true;
    }, 240);
  }
  velo.addEventListener('click', cerrar);
  document.getElementById('hojaX').addEventListener('click', cerrar);
  document.getElementById('pedidoX').addEventListener('click', cerrar);
  document.addEventListener('keydown', e => e.key === 'Escape' && cerrar());

  /* ---------- selección de variante y opciones ---------- */
  let actual = null;   // {prod, et, precio, ops:Set, cant}

  document.addEventListener('click', e => {
    const boton = e.target.closest('.add');
    if (!boton) return;
    abrirHoja(JSON.parse(boton.dataset.p));
  });

  function abrirHoja(prod){
    actual = { prod, i: 0, ops: prod.g ? prod.g.map(() => new Set()) : [], cant: 1 };
    document.getElementById('hojaTit').textContent = prod.n;
    pintarHoja();
    abrir(hoja);
  }

  function pintarHoja(){
    const { prod, i, ops } = actual;
    let html = '';

    if (prod.v.length > 1){
      html += `<div class="grupo-op"><h4>Elige una presentación</h4><div class="ops">` +
        prod.v.map(([et, p], n) => `
          <label class="op ${n === i ? 'on' : ''}">
            <input type="radio" name="var" value="${n}" ${n === i ? 'checked' : ''}>
            <span>${esc(et) || 'Precio único'}</span><b>${pesos(p)}</b>
          </label>`).join('') + `</div></div>`;
    }

    (prod.g || []).forEach((g, gi) => {
      const multiple = g.max > 1;
      const cuantas = multiple
        ? (g.min === g.max ? `Elige ${g.max}` : `Elige hasta ${g.max}`)
        : (g.min === 0 ? 'Opcional' : 'Elige 1');
      html += `<div class="grupo-op" data-g="${gi}">
        <h4>${esc(g.t)} <small>${cuantas}</small></h4><div class="ops">` +
        g.o.map(([nombre, extra], oi) => `
          <label class="op ${ops[gi].has(oi) ? 'on' : ''}">
            <input type="${multiple ? 'checkbox' : 'radio'}" name="g${gi}" value="${oi}"
              ${ops[gi].has(oi) ? 'checked' : ''}>
            <span>${esc(nombre)}</span>${extra ? `<b>+${pesos(extra)}</b>` : ''}
          </label>`).join('') + `</div></div>`;
    });

    document.getElementById('hojaCpo').innerHTML = html;
    document.getElementById('cantN').textContent = actual.cant;
    document.getElementById('hojaTotal').textContent = pesos(precioActual() * actual.cant);
  }

  function precioActual(){
    const { prod, i, ops } = actual;
    let p = prod.v[i] ? prod.v[i][1] : 0;
    (prod.g || []).forEach((g, gi) => ops[gi].forEach(oi => { p += g.o[oi][1]; }));
    return p;
  }

  document.getElementById('hojaCpo').addEventListener('change', e => {
    const entrada = e.target;
    if (entrada.name === 'var'){ actual.i = +entrada.value; pintarHoja(); return; }

    const gi = +entrada.closest('.grupo-op').dataset.g;
    const oi = +entrada.value;
    const grupo = actual.prod.g[gi];

    if (grupo.max > 1){
      if (entrada.checked){
        // Al llegar al máximo, la nueva sustituye a la más antigua.
        if (actual.ops[gi].size >= grupo.max) actual.ops[gi].delete([...actual.ops[gi]][0]);
        actual.ops[gi].add(oi);
      } else {
        actual.ops[gi].delete(oi);
      }
    } else {
      actual.ops[gi] = new Set([oi]);
    }
    pintarHoja();
  });

  document.getElementById('cantMas').addEventListener('click', () => {
    actual.cant = Math.min(50, actual.cant + 1); pintarHoja();
  });
  document.getElementById('cantMenos').addEventListener('click', () => {
    actual.cant = Math.max(1, actual.cant - 1); pintarHoja();
  });

  document.getElementById('hojaAdd').addEventListener('click', () => {
    const { prod, i, ops, cant } = actual;

    // Falta algún grupo obligatorio: se avisa en vez de mandar un pedido incompleto.
    const falta = (prod.g || []).findIndex((g, gi) => ops[gi].size < g.min);
    if (falta >= 0){
      const grupo = document.querySelector(`.grupo-op[data-g="${falta}"]`);
      grupo.classList.add('falta');
      grupo.scrollIntoView({ block:'center', behavior:'smooth' });
      setTimeout(() => grupo.classList.remove('falta'), 1600);
      return;
    }

    const elegidas = (prod.g || []).flatMap((g, gi) => [...ops[gi]].map(oi => g.o[oi][0]));
    const et = prod.v[i] ? prod.v[i][0] : '';
    const k = [prod.id, i, ...elegidas].join('|');

    const ya = pedido.find(it => it.k === k);
    if (ya) ya.q = Math.min(99, ya.q + cant);
    else pedido.push({ k, n: prod.n, et, pu: precioActual(), ops: elegidas, q: cant });

    guardar(); pintarPedido(); cerrar();
    avisoBreve(`${prod.n} se agregó a tu pedido`);
  });

  /* ---------- resumen del pedido ---------- */
  function pintarPedido(){
    const cpo = document.getElementById('pedidoCpo');

    cpo.innerHTML = pedido.length ? pedido.map(it => `
      <div class="linea" data-k="${esc(it.k)}">
        <div class="linea-txt">
          <b>${esc(it.n)}</b>
          ${it.et ? `<span>${esc(it.et)}</span>` : ''}
          ${it.ops.length ? `<span>${esc(it.ops.join(' · '))}</span>` : ''}
        </div>
        <div class="linea-cant">
          <button type="button" data-mas="-1" aria-label="Quitar uno de ${esc(it.n)}">−</button>
          <b>${it.q}</b>
          <button type="button" data-mas="1" aria-label="Agregar uno de ${esc(it.n)}">+</button>
        </div>
        <b class="linea-pz">${pesos(it.pu * it.q)}</b>
      </div>`).join('')
      : `<p class="pedido-vacio">Todavía no has agregado nada.<br>
         Toca el <b>+</b> de cualquier producto para empezar.</p>`;

    document.getElementById('pedidoTotal').textContent = pesos(total());
    document.getElementById('enviar').href = enlaceWa();

    const n = piezas();
    const cuenta = document.getElementById('fabCuenta');
    cuenta.textContent = n;
    cuenta.hidden = n === 0;
    fab.classList.toggle('con-pedido', n > 0);
  }

  document.getElementById('pedidoCpo').addEventListener('click', e => {
    const boton = e.target.closest('[data-mas]');
    if (!boton) return;
    const it = pedido.find(x => x.k === boton.closest('.linea').dataset.k);
    it.q += +boton.dataset.mas;
    if (it.q < 1) pedido.splice(pedido.indexOf(it), 1);
    guardar(); pintarPedido();
  });

  document.getElementById('vaciar').addEventListener('click', () => {
    if (!pedido.length || !confirm('¿Vaciar el pedido?')) return;
    pedido = []; guardar(); pintarPedido();
  });

  /* ---------- mensaje de WhatsApp ---------- */
  function enlaceWa(){
    const lineas = pedido.map(it => {
      const detalle = [it.et, ...it.ops].filter(Boolean).join(', ');
      return `• ${it.q}× ${it.n}${detalle ? ` (${detalle})` : ''} — ${pesos(it.pu * it.q)}`;
    });
    const texto = [CFG.saludo, '', ...lineas, '', `Total estimado: ${pesos(total())}`].join('\n');

    return `https://wa.me/${CFG.wa}?text=${encodeURIComponent(texto)}`;
  }

  fab.addEventListener('click', () => { pintarPedido(); abrir(cajon); });

  /* aviso breve al agregar */
  let temporizador;
  function avisoBreve(msg){
    let caja = document.getElementById('avisoPedido');
    if (!caja){
      caja = document.createElement('div');
      caja.id = 'avisoPedido';
      caja.className = 'aviso-pedido';
      caja.setAttribute('role', 'status');
      document.body.appendChild(caja);
    }
    caja.textContent = msg;
    caja.classList.add('on');
    clearTimeout(temporizador);
    temporizador = setTimeout(() => caja.classList.remove('on'), 2400);
  }

  pintarPedido();
})();

/* ---------- índice lateral: marca el grupo que se está viendo ----------
   Solo se ve en escritorio; en móvil el observador ni se crea. */
(function(){
  const enlaces = $$('#indice a');
  if (!enlaces.length || !('IntersectionObserver' in window)) return;

  const porId = new Map(enlaces.map(a => [a.getAttribute('href').slice(1), a]));

  const observador = new IntersectionObserver(entradas => {
    entradas.forEach(e => {
      if (!e.isIntersecting) return;
      enlaces.forEach(a => a.classList.remove('on'));
      porId.get(e.target.id)?.classList.add('on');
    });
    // La franja de observación es angosta: si el scroll quedó entre dos
    // grupos, se conserva la última marca en vez de dejar el índice apagado.
  }, { rootMargin: '-170px 0px -70% 0px' });

  $$('.grupo').forEach(g => observador.observe(g));
})();
