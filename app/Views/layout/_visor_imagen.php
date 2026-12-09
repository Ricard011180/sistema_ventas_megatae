<?php
/**
 * Visor de imágenes en modal (reutilizable).
 *
 * Uso: incluir una vez en la vista y poner en cualquier enlace o botón:
 *   <a href="URL_IMAGEN" data-visor-imagen data-visor-titulo="Título">Ver</a>
 * Al hacer clic abre la imagen en el modal (con zoom y giro) en lugar de otra pestaña.
 * Si JavaScript falla, el enlace sigue abriendo la imagen normalmente.
 */
if (!empty($GLOBALS['__visorImagenIncluido'])) {
    return;
}
$GLOBALS['__visorImagenIncluido'] = true;
?>
<div id="visorImagen" class="hidden fixed inset-0 z-[9500] items-center justify-center bg-black/80 px-3 py-4 sm:px-6"
     role="dialog" aria-modal="true" aria-labelledby="visorTitulo">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-full flex flex-col overflow-hidden">
    <div class="flex items-center justify-between gap-3 px-4 sm:px-5 py-3 border-b border-slate-100">
      <h3 id="visorTitulo" class="font-semibold text-slate-800 truncate">Imagen</h3>
      <div class="flex items-center gap-1 shrink-0">
        <button type="button" onclick="visorZoom(-0.25)" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="Alejar" aria-label="Alejar">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M8 11h6" stroke-linecap="round"/></svg>
        </button>
        <span id="visorNivel" class="text-xs text-slate-500 w-11 text-center tabular-nums">100%</span>
        <button type="button" onclick="visorZoom(0.25)" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="Acercar" aria-label="Acercar">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M8 11h6M11 8v6" stroke-linecap="round"/></svg>
        </button>
        <button type="button" onclick="visorGirar()" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="Girar" aria-label="Girar">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true"><path d="M20 11a8 8 0 10-2.3 5.7M20 4v7h-7" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <a id="visorAbrir" href="#" target="_blank" rel="noopener" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="Abrir en otra pestaña" aria-label="Abrir en otra pestaña">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 01-1 1H5a1 1 0 01-1-1V7a1 1 0 011-1h5" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
        <button type="button" onclick="cerrarVisorImagen()" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="Cerrar (Esc)" aria-label="Cerrar">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke-linecap="round"/></svg>
        </button>
      </div>
    </div>
    <div id="visorContenedor" class="relative flex-1 overflow-auto bg-slate-50 min-h-[40vh]">
      <div id="visorCargando" class="absolute inset-0 flex items-center justify-center text-sm text-slate-500">Cargando imagen…</div>
      <div id="visorError" class="hidden absolute inset-0 flex items-center justify-center text-sm text-red-600">No se pudo cargar la imagen.</div>
      <img id="visorImg" alt="" class="hidden mx-auto select-none" style="max-height:75vh;max-width:100%;cursor:zoom-in;transition:transform .15s ease">
    </div>
  </div>
</div>
<script>
  (function () {
    var modal = document.getElementById('visorImagen');
    var img = document.getElementById('visorImg');
    var nivel = 1, giro = 0;

    function aplicar() {
      img.style.width = nivel > 1 ? (nivel * 100) + '%' : '';
      img.style.maxWidth = nivel > 1 ? 'none' : '100%';
      img.style.maxHeight = nivel > 1 ? 'none' : '75vh';
      img.style.transform = 'rotate(' + giro + 'deg)';
      img.style.margin = (giro % 180 !== 0) ? '12% auto' : '0 auto';
      img.style.cursor = nivel > 1 ? 'zoom-out' : 'zoom-in';
      document.getElementById('visorNivel').textContent = Math.round(nivel * 100) + '%';
    }
    window.visorZoom = function (paso) { nivel = Math.min(4, Math.max(1, nivel + paso)); aplicar(); };
    window.visorGirar = function () { giro = (giro + 90) % 360; aplicar(); };

    window.abrirVisorImagen = function (src, titulo) {
      nivel = 1; giro = 0; aplicar();
      document.getElementById('visorTitulo').textContent = titulo || 'Imagen';
      document.getElementById('visorAbrir').href = src;
      document.getElementById('visorCargando').classList.remove('hidden');
      document.getElementById('visorError').classList.add('hidden');
      img.classList.add('hidden');
      img.onload = function () { document.getElementById('visorCargando').classList.add('hidden'); img.classList.remove('hidden'); };
      img.onerror = function () { document.getElementById('visorCargando').classList.add('hidden'); document.getElementById('visorError').classList.remove('hidden'); };
      img.src = src;
      modal.classList.remove('hidden'); modal.classList.add('flex');
    };
    window.cerrarVisorImagen = function () {
      modal.classList.add('hidden'); modal.classList.remove('flex');
      img.removeAttribute('src');
    };

    img.addEventListener('click', function () { nivel = nivel > 1 ? 1 : 2; aplicar(); });
    modal.addEventListener('click', function (e) { if (e.target === modal) window.cerrarVisorImagen(); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal.classList.contains('flex')) window.cerrarVisorImagen();
    });
    // Delegado: funciona también con filas que llegan por la búsqueda en vivo
    document.addEventListener('click', function (e) {
      var a = e.target.closest ? e.target.closest('[data-visor-imagen]') : null;
      if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
      e.preventDefault();
      window.abrirVisorImagen(a.getAttribute('href') || a.getAttribute('data-src'), a.getAttribute('data-visor-titulo'));
    });
  })();
</script>
