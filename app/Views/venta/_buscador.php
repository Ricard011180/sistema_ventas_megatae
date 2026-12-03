<?php /* Buscador de ventas del vendedor (ICC o DN): muestra en qué estatus está cada una. */ ?>
<div class="mb-5">
  <div class="relative">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
         class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
      <circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.35-4.35" stroke-linecap="round"></path>
    </svg>
    <input type="text" id="buscadorVentas" autocomplete="off" inputmode="numeric"
           placeholder="Buscar ICC o DN (mín. 3 dígitos): estatus de mi venta, si está en stock o si no existe"
           class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-9 py-2.5 text-sm
                  focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <button type="button" id="limpiarBuscadorVentas" aria-label="Limpiar"
            class="hidden absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-lg leading-none px-1">&times;</button>
  </div>
  <div id="resultadosVentas" class="hidden mt-3 bg-white rounded-2xl shadow overflow-hidden"></div>
</div>

<script>
(function () {
  var URL_BUSCAR = <?= json_encode(url('venta/buscarVentas')) ?>;
  var input = document.getElementById('buscadorVentas');
  var caja = document.getElementById('resultadosVentas');
  var limpiar = document.getElementById('limpiarBuscadorVentas');
  var temporizador = null, ultima = 0;
  var COLORES = {PENDIENTE: 'bg-yellow-100 text-yellow-700', EXITOSO: 'bg-blue-100 text-blue-700', RECHAZADO: 'bg-red-100 text-red-700',
                 DISPONIBLE: 'bg-green-100 text-green-700', OTRO_ASESOR: 'bg-slate-200 text-slate-700', YA_REGISTRADO: 'bg-orange-100 text-orange-700'};
  var ETIQUETAS = {DISPONIBLE: 'DISPONIBLE EN STOCK', OTRO_ASESOR: 'ASIGNADO A OTRO ASESOR', YA_REGISTRADO: 'YA REGISTRADO POR OTRO ASESOR'};

  function el(tag, cls, texto) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (texto !== undefined && texto !== null) e.textContent = texto;
    return e;
  }

  function mensaje(texto) {
    caja.innerHTML = '';
    caja.appendChild(el('p', 'px-4 py-5 text-center text-sm text-slate-400', texto));
  }

  function pintar(res) {
    if (!res.length) { mensaje('No se encuentra en la base de datos: ese ICC o DN no existe.'); return; }
    caja.innerHTML = '';
    var lista = el('div', 'divide-y divide-slate-100');
    res.forEach(function (r) {
      var fila = el('div', 'px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2');
      var izq = el('div', 'min-w-0');
      izq.appendChild(el('p', 'font-medium text-slate-800 break-all', 'ICC ' + r.icc));
      var det = [r.dn ? 'DN ' + r.dn : null, r.compania, r.tipo, r.producto, r.venta, r.fecha].filter(Boolean).join(' · ');
      izq.appendChild(el('p', 'text-xs text-slate-500 mt-0.5', det));
      if (r.motivo) izq.appendChild(el('p', 'text-xs text-red-600 mt-0.5', 'Motivo: ' + r.motivo));
      var der = el('span', 'inline-block self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold ' + (COLORES[r.estatus] || 'bg-slate-100 text-slate-700'), ETIQUETAS[r.estatus] || r.estatus);
      fila.appendChild(izq); fila.appendChild(der); lista.appendChild(fila);
    });
    caja.appendChild(lista);
  }

  function buscar() {
    var q = input.value.replace(/\s+/g, '');
    limpiar.classList.toggle('hidden', input.value === '');
    if (q.length === 0) { caja.classList.add('hidden'); return; }
    caja.classList.remove('hidden');
    if (q.length < 3) { mensaje('Escribe al menos 3 dígitos.'); return; }
    var id = ++ultima;
    fetch(URL_BUSCAR + '&q=' + encodeURIComponent(q), {credentials: 'same-origin'})
      .then(function (r) { return r.json(); })
      .then(function (d) { if (id === ultima) pintar(d.resultados || []); })
      .catch(function () { if (id === ultima) mensaje('No se pudo buscar. Intenta de nuevo.'); });
  }

  input.addEventListener('input', function () { clearTimeout(temporizador); temporizador = setTimeout(buscar, 300); });
  limpiar.addEventListener('click', function () { input.value = ''; buscar(); input.focus(); });
})();
</script>
