/* ==========================================================
   Encuadre de imágenes
   Antes el servidor recortaba por el centro y a veces cortaba
   justo lo que importaba. Aquí el dueño elige qué se ve: se
   arrastra la foto dentro del marco y se acerca con la barra.

   No recorta la imagen en el navegador: devuelve el rectángulo
   elegido en fracciones (0 a 1) de la imagen original y el
   recorte de verdad lo hace PHP sobre el archivo a tamaño
   completo, sin perder calidad.
   ========================================================== */

/**
 * Abre el encuadre y resuelve con {recorte, archivo}, o con null si se cancela.
 *
 * Si la foto pesa más de lo que acepta el servidor (el php.ini suele cortar en
 * 2 MB y cualquier foto de celular lo pasa), se reduce aquí mismo con el
 * recorte ya aplicado. En ese caso `recorte` viene null porque el archivo que
 * se sube ya está recortado.
 *
 * @param {File}   archivo
 * @param {object} opciones
 * @param {number} opciones.aspecto       ancho/alto del marco (1 = cuadrado)
 * @param {string} opciones.titulo
 * @param {string} opciones.ayuda
 * @param {number} opciones.limiteBytes   tamaño máximo que acepta el servidor
 */
export function encuadrar(archivo, opciones = {}) {
  const {
    aspecto = 1, titulo = 'Encuadra la imagen', ayuda = '', limiteBytes = Infinity,
  } = opciones;

  return new Promise(resolve => {
    const url = URL.createObjectURL(archivo);
    const img = new Image();

    img.onerror = () => { URL.revokeObjectURL(url); resolve(null); };
    img.onload = () => montar(img, url, { aspecto, titulo, ayuda, limiteBytes, archivo }, resolve);
    img.src = url;
  });
}

/**
 * Dibuja solo el trozo elegido en un lienzo y lo exporta como WebP, bajando
 * tamaño y calidad hasta que entre en el límite. Devuelve null si no lo logra.
 */
async function reducir(img, r, limiteBytes) {
  const W = img.naturalWidth, H = img.naturalHeight;
  const sx = r.x * W, sy = r.y * H, sw = r.w * W, sh = r.h * H;

  for (const [maxAncho, calidad] of [[1600, .85], [1280, .8], [1000, .75], [800, .7]]) {
    const escala = Math.min(1, maxAncho / sw);
    const lienzo = document.createElement('canvas');
    lienzo.width = Math.max(1, Math.round(sw * escala));
    lienzo.height = Math.max(1, Math.round(sh * escala));
    lienzo.getContext('2d').drawImage(img, sx, sy, sw, sh, 0, 0, lienzo.width, lienzo.height);

    const blob = await new Promise(res => lienzo.toBlob(res, 'image/webp', calidad));
    if (blob && blob.size <= limiteBytes) {
      return new File([blob], 'imagen.webp', { type: 'image/webp' });
    }
  }

  return null;
}

function montar(img, url, { aspecto, titulo, ayuda, limiteBytes, archivo }, resolve) {
  const velo = document.createElement('div');
  velo.className = 'rec-velo';
  velo.innerHTML = `
    <div class="rec-caja" role="dialog" aria-modal="true" aria-label="${titulo}">
      <h3>${titulo}</h3>
      <div class="rec-marco" style="aspect-ratio:${aspecto}">
        <img alt="Vista previa" draggable="false">
        <div class="rec-rejilla" aria-hidden="true"></div>
      </div>
      <label class="rec-zoom">
        <span>Acercar</span>
        <input type="range" min="1" max="4" step="0.01" value="1" aria-label="Nivel de acercamiento">
      </label>
      <p class="rec-ayuda">${ayuda || 'Arrastra la imagen para mover lo que quieres que se vea.'}</p>
      <div class="rec-pie">
        <button type="button" class="btn rec-no">Cancelar</button>
        <button type="button" class="btn btn-1 rec-si">Usar este encuadre</button>
      </div>
    </div>`;
  document.body.appendChild(velo);

  const marco = velo.querySelector('.rec-marco');
  const vista = velo.querySelector('.rec-marco img');
  const zoom = velo.querySelector('.rec-zoom input');
  vista.src = url;

  const W = img.naturalWidth, H = img.naturalHeight;
  let Fw = 0, Fh = 0, base = 1, z = 1, tx = 0, ty = 0;

  // Escala mínima con la que la imagen sigue cubriendo el marco entero:
  // así nunca quedan franjas vacías dentro del encuadre.
  function medir(){
    Fw = marco.clientWidth;
    Fh = marco.clientHeight;
    base = Math.max(Fw / W, Fh / H);
  }

  function limitar(){
    tx = Math.min(0, Math.max(Fw - W * base * z, tx));
    ty = Math.min(0, Math.max(Fh - H * base * z, ty));
  }

  function pintar(){
    vista.style.width = `${W * base * z}px`;
    vista.style.height = `${H * base * z}px`;
    vista.style.transform = `translate(${tx}px, ${ty}px)`;
  }

  function centrar(){
    medir();
    tx = (Fw - W * base * z) / 2;
    ty = (Fh - H * base * z) / 2;
    limitar();
    pintar();
  }

  centrar();
  // El marco puede medir 0 si el diálogo aún no terminó de abrirse.
  requestAnimationFrame(centrar);
  window.addEventListener('resize', centrar);

  /* ---------- arrastrar ---------- */
  let arrastrando = false, px = 0, py = 0;

  marco.addEventListener('pointerdown', e => {
    arrastrando = true;
    px = e.clientX; py = e.clientY;
    marco.setPointerCapture(e.pointerId);
    marco.classList.add('agarrando');
  });
  marco.addEventListener('pointermove', e => {
    if (!arrastrando) return;
    tx += e.clientX - px; ty += e.clientY - py;
    px = e.clientX; py = e.clientY;
    limitar(); pintar();
  });
  const soltar = e => {
    arrastrando = false;
    marco.classList.remove('agarrando');
    if (e.pointerId != null && marco.hasPointerCapture?.(e.pointerId)) marco.releasePointerCapture(e.pointerId);
  };
  marco.addEventListener('pointerup', soltar);
  marco.addEventListener('pointercancel', soltar);

  /* ---------- acercar ---------- */
  // Se acerca hacia el centro del marco: el punto que el dueño está mirando
  // se queda donde está en vez de irse hacia una esquina.
  function aplicarZoom(nuevo){
    const anterior = z;
    z = Math.min(4, Math.max(1, nuevo));
    tx = Fw / 2 - (Fw / 2 - tx) * (z / anterior);
    ty = Fh / 2 - (Fh / 2 - ty) * (z / anterior);
    limitar(); pintar();
    zoom.value = z;
  }

  zoom.addEventListener('input', () => aplicarZoom(parseFloat(zoom.value)));
  marco.addEventListener('wheel', e => {
    e.preventDefault();
    aplicarZoom(z * (e.deltaY < 0 ? 1.08 : 0.92));
  }, { passive: false });

  /* ---------- cerrar ---------- */
  function cerrar(valor){
    window.removeEventListener('resize', centrar);
    document.removeEventListener('keydown', teclas, true);   // mismo flag que al registrarlo
    velo.remove();
    URL.revokeObjectURL(url);
    resolve(valor);
  }

  function teclas(e){
    if (e.key === 'Escape'){ e.stopPropagation(); cerrar(null); }
    if (e.key === 'Enter') aceptar();
  }
  // En captura: si no, el Escape del cajón de edición lo cerraría por detrás.
  document.addEventListener('keydown', teclas, true);

  function recorte(){
    const escala = base * z;

    return {
      x: Math.max(0, -tx / escala / W),
      y: Math.max(0, -ty / escala / H),
      w: Math.min(1, Fw / escala / W),
      h: Math.min(1, Fh / escala / H),
    };
  }

  /**
   * Confirma el encuadre. Si el archivo original no cabe en el servidor, se
   * reduce aquí antes de devolverlo, en vez de dejar que la subida falle.
   */
  async function aceptar(){
    const r = recorte();

    if (archivo.size <= limiteBytes){
      cerrar({ recorte: r, archivo });

      return;
    }

    const boton = velo.querySelector('.rec-si');
    boton.disabled = true;
    boton.textContent = 'Optimizando la imagen…';

    const reducido = await reducir(img, r, limiteBytes);
    if (!reducido){
      boton.disabled = false;
      boton.textContent = 'Usar este encuadre';
      velo.querySelector('.rec-ayuda').innerHTML =
        '<b>La imagen es demasiado pesada y no se pudo reducir lo suficiente.</b> ' +
        'Prueba con una foto más chica.';

      return;
    }

    // Ya viene recortado: el servidor no debe volver a recortarlo.
    cerrar({ recorte: null, archivo: reducido });
  }

  velo.querySelector('.rec-si').addEventListener('click', aceptar);
  velo.querySelector('.rec-no').addEventListener('click', () => cerrar(null));
  velo.addEventListener('click', e => { if (e.target === velo) cerrar(null); });
}
