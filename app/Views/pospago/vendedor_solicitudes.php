<?php require __DIR__ . '/../layout/header.php'; ?>
<?php
  $badgeEstado = function ($e, $motivo = null) {
      if ($e === 'RECHAZADA') {
          $txt = 'Rechazada' . ($motivo === 'LISTA_NEGRA' ? ' · Lista negra' : ($motivo === 'DATOS_PERSONALES_ERRONEOS' ? ' · Datos erróneos' : ''));
          return '<span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">' . $txt . '</span>';
      }
      $c = $e === 'REALIZADA' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700';
      return '<span class="inline-block px-2 py-1 rounded-full text-xs font-semibold ' . $c . '">'
           . ($e === 'REALIZADA' ? 'Realizada' : 'Revisión') . '</span>';
  };
  $badgeComp = function ($e) {
      $c = $e === 'RECIBIDO' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600';
      return '<span class="inline-block px-2 py-1 rounded-full text-xs font-semibold ' . $c . '">'
           . ($e === 'RECIBIDO' ? 'Recibido' : 'Pendiente') . '</span>';
  };
  $baseUrl = 'pospago/misSolicitudes';
  $qs = '&buscar=' . urlencode($filtros['buscar']) . '&estado=' . urlencode($filtros['estado']);
?>

<div class="flex items-center justify-between mb-6 gap-4 flex-wrap">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Pospago · Mis solicitudes</h2>
    <p class="text-sm text-slate-500 mt-1" id="totalTxt"><?= (int) $total ?> solicitud(es) en <?= ['REVISION' => 'Revisión', 'REALIZADA' => 'Realizadas', 'RECHAZADA' => 'Rechazadas'][$filtros['estado']] ?>.</p>
  </div>
  <div class="flex flex-wrap gap-3 items-center">
    <a href="<?= url('pospago/nuevo') ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Nueva solicitud" aria-label="Nueva solicitud"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg><span>Nueva solicitud</span></a>
  <form id="formFiltros" method="GET" action="<?= url('pospago/misSolicitudes') ?>" class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
    <input type="hidden" name="url" value="pospago/misSolicitudes">
    <input type="text" name="buscar" autocomplete="off" value="<?= htmlspecialchars($filtros['buscar']) ?>" placeholder="Nombre, CURP, ID o número"
           class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <input type="hidden" name="estado" value="<?= htmlspecialchars($filtros['estado']) ?>">
    <noscript><button class="bg-indigo-600 text-white text-sm font-medium rounded-lg px-4 py-2">Buscar</button></noscript>
  </form>
  </div>
</div>

<?php
  $pestanas = ['REVISION' => 'Revisión', 'REALIZADA' => 'Realizadas', 'RECHAZADA' => 'Rechazadas'];
?>
<div class="flex flex-wrap gap-2 mb-4">
  <?php foreach ($pestanas as $k => $et):
      $activa = $filtros['estado'] === $k;
      $n = (int) ($conteos[$k] ?? 0);
      $cls = $activa ? 'bg-slate-800 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100';
      $cnt = ($k === 'RECHAZADA' && $n > 0 && !$activa) ? 'bg-red-100 text-red-700' : ($activa ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600');
  ?>
    <a href="<?= url($baseUrl) ?>&estado=<?= $k ?>" class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $cls ?>">
      <?= $et ?> <span class="ml-1 px-2 py-0.5 rounded-full text-xs <?= $cnt ?>"><?= $n ?></span>
    </a>
  <?php endforeach; ?>
</div>

<?php if (!empty($flash)): ?>
  <div class="mb-4 rounded-lg text-sm px-4 py-2 border <?= $flash['tipo'] === 'ok' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' ?>">
    <?= htmlspecialchars($flash['msg']) ?>
  </div>
<?php endif; ?>

<div id="resultados" class="transition-opacity">
<div class="bg-white rounded-2xl shadow overflow-x-auto">
  <table class="min-w-full text-sm whitespace-nowrap">
    <thead class="bg-slate-800 text-slate-200 text-left">
      <tr>
        <th class="px-4 py-3">ID solicitud</th>
        <th class="px-4 py-3">Número asignado</th>
        <th class="px-4 py-3">Compañía</th>
        <th class="px-4 py-3">Cliente</th>
        <th class="px-4 py-3">Plan</th>
        <th class="px-4 py-3">Fecha de creación</th>
        <th class="px-4 py-3">Estado</th>
        <th class="px-4 py-3">Comprobante</th>
        <th class="px-4 py-3">Acción</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($solicitudes as $s): ?>
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-3 font-medium text-slate-800"><?= sprintf('POS-%06d', $s['id']) ?></td>
          <td class="px-4 py-3 font-mono text-slate-700"><?= $s['numero_asignado'] ? htmlspecialchars($s['numero_asignado']) : '<span class="font-sans text-slate-400">—</span>' ?></td>
          <td class="px-4 py-3"><?= badgeCompania($s['compania_original'] ?? null) ?></td>
          <td class="px-4 py-3 text-slate-700"><?= htmlspecialchars($s['nombre_completo']) ?></td>
          <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($s['plan_nombre']) ?>
            <span class="text-xs text-slate-400">· <?= $s['tipo_tramite'] === 'PORTABILIDAD' ? 'Portabilidad' : 'Prepago' ?></span></td>
          <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars(date('d/m/Y', strtotime($s['fecha_creacion']))) ?></td>
          <td class="px-4 py-3"><?= $badgeEstado($s['estado'], $s['motivo_rechazo'] ?? null) ?></td>
          <td class="px-4 py-3"><?= $badgeComp($s['comprobante_estado']) ?></td>
          <td class="px-4 py-3">
            <a href="<?= url('pospago/detalle/' . $s['id']) ?>"
               class="inline-block <?= ($s['estado'] === 'RECHAZADA' && $s['motivo_rechazo'] === 'DATOS_PERSONALES_ERRONEOS') ? 'bg-amber-600 hover:bg-amber-700' : 'bg-slate-800 hover:bg-slate-700' ?> text-white text-xs font-medium rounded-lg px-3 py-1.5 transition">
              <?php if ($s['estado'] === 'RECHAZADA' && $s['motivo_rechazo'] === 'DATOS_PERSONALES_ERRONEOS'): ?>Corregir datos
              <?php else: ?><?= $s['comprobante_estado'] === 'PENDIENTE' ? 'Ver / subir comprobante' : 'Ver detalle' ?><?php endif; ?>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($solicitudes)): ?>
        <tr><td colspan="9" class="px-4 py-6 text-center text-slate-400">No tienes solicitudes en esta pestaña.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($paginas > 1): ?>
  <div class="flex items-center justify-between mt-4 text-sm">
    <span class="text-slate-500">Página <?= $pagina ?> de <?= $paginas ?></span>
    <div class="flex gap-2">
      <?php $base = url('pospago/misSolicitudes') . $qs; ?>
      <?php if ($pagina > 1): ?>
        <a href="<?= $base ?>&pagina=<?= $pagina - 1 ?>" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100">← Anterior</a>
      <?php endif; ?>
      <?php if ($pagina < $paginas): ?>
        <a href="<?= $base ?>&pagina=<?= $pagina + 1 ?>" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100">Siguiente →</a>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
</div>

<script>
  // Búsqueda dinámica: se actualiza la tabla al escribir o cambiar el estado, sin pulsar "Buscar"
  (function () {
    var form = document.getElementById('formFiltros');
    var caja = document.getElementById('resultados');
    var total = document.getElementById('totalTxt');
    if (!form || !caja) return;
    var temporizador = null, secuencia = 0;

    function buscar() {
      var n = ++secuencia;
      var params = new URLSearchParams(new FormData(form));
      var destino = location.pathname + '?' + params.toString();
      caja.style.opacity = '0.5';
      fetch(destino, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { return r.text(); })
        .then(function (html) {
          if (n !== secuencia) return;            // llegó una respuesta más vieja
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var nueva = doc.getElementById('resultados');
          if (!nueva) { location.href = destino; return; }   // p. ej. sesión vencida
          caja.innerHTML = nueva.innerHTML;
          var t = doc.getElementById('totalTxt');
          if (t && total) total.innerHTML = t.innerHTML;
          history.replaceState(null, '', destino);
          caja.style.opacity = '';
        })
        .catch(function () { if (n === secuencia) { caja.style.opacity = ''; } });
    }

    form.addEventListener('input', function (e) {
      if (e.target.name === 'buscar') { clearTimeout(temporizador); temporizador = setTimeout(buscar, 300); }
    });
    form.addEventListener('change', function (e) {
      if (e.target.name === 'estado') { clearTimeout(temporizador); buscar(); }
    });
    form.addEventListener('submit', function (e) {   // Enter: busca sin recargar
      e.preventDefault(); clearTimeout(temporizador); buscar();
    });
  })();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
