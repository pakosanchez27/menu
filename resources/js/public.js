/* ============================================================
   Menú público · La tierra del café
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

$('#btnCafe').addEventListener('click', function(){
  sinCafe = !sinCafe;
  this.classList.toggle('on', sinCafe);
  this.setAttribute('aria-pressed', sinCafe);
  aplicar();
});

$('#q').addEventListener('input', e => { texto = e.target.value; aplicar(); });

/* ---------- cenefa de granos (patrón SVG) ---------- */
(function(){
  const b = encodeURIComponent(
    `<svg xmlns="http://www.w3.org/2000/svg" width="120" height="34" viewBox="0 0 120 34">
      ${[[14,17,-30],[42,12,18],[68,20,-12],[96,14,34]].map(([x,y,r])=>
        `<g transform="translate(${x} ${y}) rotate(${r})">
          <ellipse rx="9" ry="13" fill="#8A5A2B"/>
          <ellipse rx="9" ry="13" fill="none" stroke="#4A2C15" stroke-width="1.6"/>
          <path d="M0 -12 C -3 -6, 3 -2, 0 2 C -3 6, 3 8, 0 12"
                stroke="#4A2C15" stroke-width="1.6" fill="none" stroke-linecap="round"/>
        </g>`).join('')}
    </svg>`);
  const c = $('#cenefa1');
  if (c) c.style.backgroundImage = `url("data:image/svg+xml,${b}")`;
})();
