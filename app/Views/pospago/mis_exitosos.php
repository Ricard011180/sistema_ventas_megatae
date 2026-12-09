<?php require __DIR__ . '/../layout/header.php'; ?>
<?php
  $qs = '&buscar=' . urlencode($filtros['buscar']) . '&desde=' . urlencode($filtros['desde']) . '&hasta=' . urlencode($filtros['hasta']);
?>

<div class="flex items-center justify-between mb-6 gap-4 flex-wrap">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Pospago · Mis trámites exitosos</h2>
    <p class="text-sm text-slate-500 mt-1" id="totalTxt"><?= (int) $total ?> trámite(s) exitoso(s).</p>
    <p class="text-xs text-slate-400 mt-1">Exitoso = plan realizado, vinculado, SNS Movistar y llamada ACTIVA CONTESTO o ACTIVA NO CONTESTO.</p>
  </div>

  <form id="formFiltros" method="GET" action="<?= url('pospago/misExitosos') ?>" class="flex flex-col sm:flex-row sm:items-end gap-2 w-full sm:w-auto">
    <input type="hidden" name="url" value="pospago/misExitosos">
    <input type="text" name="buscar" autocomplete="off" value="<?= htmlspecialchars($filtros['buscar']) ?>"
           placeholder="Cliente, línea o ID"
           class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <div>
      <label class="block text-xs text-slate-500 mb-1">Realizada desde</label>
      <input type="date" name="desde" value="<?= htmlspecialchars($filtros['desde']) ?>"
             class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    </div>
    <div>
      <label class="block text-xs text-slate-500 mb-1">Hasta</label>
      <input type="date" name="hasta" value="<?= htmlspecialchars($filtros['hasta']) ?>"
             class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    </div>
  </form>
</div>

<div id="resultados" class="transition-opacity">
  <div class="bg-white rounded-2xl shadow overflow-x-auto">
    <table class="min-w-full text-sm whitespace-nowrap">
      <thead class="bg-slate-800 text-slate-200 text-left">
        <tr>
          <th class="px-4 py-3">ID</th>
          <th class="px-4 py-3">Número asignado</th>
          <th class="px-4 py-3">Compañía</th>
          <th class="px-4 py-3">Cliente</th>
          <th class="px-4 py-3">Plan</th>
          <th class="px-4 py-3">Fecha realizada</th>
          <th class="px-4 py-3">Llamada</th>
          <th class="px-4 py-3"></th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($filas as $r): ?>
          <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 font-medium text-slate-800"><?= sprintf('POS-%06d', $r['id']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['numero_asignado'] ?? '—') ?></td>
            <td class="px-4 py-3"><?= badgeCompania($r['compania_original'] ?? null) ?></td>
            <td class="px-4 py-3 text-slate-700"><?= htmlspecialchars($r['nombre_completo']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['plan_nombre']) ?></td>
            <td class="px-4 py-3 text-slate-500"><?= !empty($r['fecha_realizada']) ? htmlspecialchars(date('d/m/Y', strtotime($r['fecha_realizada']))) : '—' ?></td>
            <td class="px-4 py-3"><span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700"><?= htmlspecialchars(str_replace('_', ' ', $r['gestion_llamada'])) ?></span></td>
            <td class="px-4 py-3"><a class="text-indigo-600 hover:underline inline-flex items-center justify-center p-2.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-800" href="<?= url('pospago/detalle/' . (int) $r['id']) ?>" title="Ver detalle" aria-label="Ver detalle"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" stroke-linejoin="round"/><circle cx="12" cy="12" r="3"/></svg><span>Ver detalle</span></a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($filas)): ?>
          <tr><td colspan="8" class="px-4 py-6 text-center text-slate-400">Aún no tienes trámites exitosos<?= ($filtros['buscar'] !== '' || $filtros['desde'] !== '' || $filtros['hasta'] !== '') ? ' con esos filtros' : '' ?>.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($paginas > 1): ?>
    <div class="flex items-center justify-between mt-4 text-sm">
      <span class="text-slate-500">Página <?= $pagina ?> de <?= $paginas ?></span>
      <div class="flex gap-2">
        <?php $base = url('pospago/misExitosos') . $qs; ?>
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
  (function () {
    var form = document.getElementById('formFiltros');
    var caja = document.getElementById('resultados');
    var total = document.getElementById('totalTxt');
    var temporizador = null, secuencia = 0;
    function buscar() {
      var n = ++secuencia;
      var destino = location.pathname + '?' + new URLSearchParams(new FormData(form)).toString();
      caja.style.opacity = '0.5';
      fetch(destino, { credentials: 'same-origin' })
        .then(function (r) { return r.text(); })
        .then(function (html) {
          if (n !== secuencia) return;
          var doc = new DOMParser().parseFromString(html, 'text/html');
          var nueva = doc.getElementById('resultados');
          if (!nueva) { location.href = destino; return; }
          caja.innerHTML = nueva.innerHTML;
          var t = doc.getElementById('totalTxt');
          if (t) total.innerHTML = t.innerHTML;
          history.replaceState(null, '', destino);
          caja.style.opacity = '';
        })
        .catch(function () { if (n === secuencia) caja.style.opacity = ''; });
    }
    form.addEventListener('input', function (e) {
      if (e.target.name === 'buscar') { clearTimeout(temporizador); temporizador = setTimeout(buscar, 300); }
    });
    form.addEventListener('change', function (e) {
      if (e.target.name === 'desde' || e.target.name === 'hasta') { clearTimeout(temporizador); buscar(); }
    });
    form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(temporizador); buscar(); });
  })();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
