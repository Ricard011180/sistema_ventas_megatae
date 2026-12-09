<?php require __DIR__ . '/../layout/header.php'; ?>
<?php $tipoCarga = 'icc'; include __DIR__ . '/../pospago/_selector_carga.php'; ?>
<?php
  $etSim = ['ESIM' => 'eSIM', 'FISICA' => 'Física', 'ENTREGA_INMEDIATA' => 'Entrega inmediata'];
  $qs = '&buscar=' . urlencode($buscar);
?>

<div class="flex items-center justify-between mb-6 gap-4 flex-wrap">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Carga de archivo · ICC</h2>
    <p class="text-sm text-slate-500 mt-1">Sube el archivo con las líneas y su ICC.</p>
  </div>
</div>

<?php if (!empty($exito)): ?>
  <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3"><?= htmlspecialchars($exito) ?></div>
<?php endif; ?>
<?php if (!empty($errores)): ?>
  <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
    <?php foreach ($errores as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (empty($preview)): ?>
<section class="bg-white rounded-2xl shadow p-6 max-w-2xl">
  <form method="POST" action="<?= url('icc/index') ?>" enctype="multipart/form-data" class="space-y-4" id="formIcc">
    <input type="hidden" name="accion" value="previsualizar">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-5">Archivo (.xlsx o .csv)</label>
      <input type="file" name="archivo" required accept=".xlsx,.csv"
             class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium hover:file:bg-indigo-100">
    </div>
    <div class="flex justify-end">
      <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Revisar archivo" aria-label="Revisar archivo"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5z" stroke-linejoin="round"/><path d="M14 3v5h5M9 14l2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Revisar archivo</span></button>
    </div>
  </form>
</section>

<?php else:
  $c = $preview['cuenta'];
  $badge = function ($estado) {
      $map = ['OK' => 'bg-green-100 text-green-700', 'AVISO' => 'bg-amber-100 text-amber-700', 'ERROR' => 'bg-red-100 text-red-700'];
      $txt = ['OK' => 'Se actualizará', 'AVISO' => 'Aviso', 'ERROR' => 'Error'];
      return '<span class="inline-block px-2 py-1 rounded-full text-xs font-semibold ' . $map[$estado] . '">' . $txt[$estado] . '</span>';
  };
?>
<section class="mb-4">
  <p class="text-sm text-slate-600 mb-3">Archivo: <strong><?= htmlspecialchars($preview['archivo']) ?></strong></p>
  <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
    <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Filas leídas</p><p class="text-2xl font-bold text-slate-800"><?= (int) $c['total'] ?></p></div>
    <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Se asignarán</p><p class="text-2xl font-bold text-green-600"><?= (int) $c['importar'] ?></p></div>
    <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Avisos</p><p class="text-2xl font-bold text-amber-600"><?= (int) $c['avisos'] ?></p></div>
    <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Con error (no se guardan)</p><p class="text-2xl font-bold text-red-600"><?= (int) $c['errores'] ?></p></div>
  </div>
</section>

<div class="bg-white rounded-2xl shadow overflow-x-auto mb-4">
  <table class="min-w-full text-sm">
    <thead class="bg-slate-800 text-slate-200 text-left">
      <tr>
        <th class="px-4 py-3">Fila</th>
        <th class="px-4 py-3">Línea</th>
        <th class="px-4 py-3">ICC</th>
        <th class="px-4 py-3">Solicitud</th>
        <th class="px-4 py-3">Resultado</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($preview['filas'] as $r): ?>
        <tr class="<?= $r['estado'] === 'ERROR' ? 'bg-red-50/40' : '' ?>">
          <td class="px-4 py-2 text-slate-500"><?= (int) $r['fila'] ?></td>
          <td class="px-4 py-2 font-medium text-slate-800"><?= htmlspecialchars($r['linea']) ?></td>
          <td class="px-4 py-2 text-slate-600"><?= htmlspecialchars($r['icc'] ?: ($r['icc_txt'] ?: '—')) ?></td>
          <td class="px-4 py-2 text-slate-600">
            <?php if ($r['solicitud_id']): ?>
              <a class="text-indigo-600 hover:underline" target="_blank" rel="noopener" href="<?= url('pospago/detalle/' . $r['solicitud_id']) ?>"><?= sprintf('POS-%06d', $r['solicitud_id']) ?></a>
              <span class="text-xs text-slate-400">· <?= htmlspecialchars($r['cliente']) ?></span>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td class="px-4 py-2">
            <?= $badge($r['estado']) ?>
            <?php if ($r['mensaje']): ?><span class="block text-xs text-slate-500 mt-1"><?= htmlspecialchars($r['mensaje']) ?></span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3">
  <a href="<?= url('icc/index') ?>" class="px-4 py-2.5 text-sm font-medium text-center text-slate-600 hover:text-slate-800">Cancelar / subir otro archivo</a>
  <?php if ($c['importar'] > 0): ?>
    <form method="POST" action="<?= url('icc/index') ?>">
      <input type="hidden" name="accion" value="confirmar">
      <input type="hidden" name="token" value="<?= htmlspecialchars($preview['token']) ?>">
      <button type="submit"
              data-confirmar="¿Guardar <?= (int) $c['importar'] ?> registro(s)? Las filas con error no se guardarán." class="w-full sm:w-auto bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
        Confirmar y guardar <?= (int) $c['importar'] ?> registro(s)
      </button>
    </form>
  <?php else: ?>
    <p class="text-sm text-red-600 self-center">No hay registros válidos para guardar. Corrige el archivo y vuelve a subirlo.</p>
  <?php endif; ?>
</div>
<?php endif; ?>


<h3 class="mt-8 mb-3 font-semibold text-slate-800">Solicitudes sin ICC <span id="totalTxt" class="text-sm font-normal text-slate-500"><?= (int) $total ?> pendiente(s)</span></h3>
<form id="formFiltros" method="GET" action="<?= url('icc/index') ?>" class="mb-3">
  <input type="hidden" name="url" value="icc/index">
  <input type="text" name="buscar" autocomplete="off" value="<?= htmlspecialchars($buscar) ?>"
         placeholder="Nombre, CURP, línea o ID"
         class="w-full sm:w-72 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
</form>

<div id="resultados" class="transition-opacity">
  <div class="bg-white rounded-2xl shadow overflow-x-auto">
    <table class="min-w-full text-sm whitespace-nowrap">
      <thead class="bg-slate-800 text-slate-200 text-left">
        <tr>
          <th class="px-4 py-3">ID</th>
          <th class="px-4 py-3">Número asignado</th>
          <th class="px-4 py-3">Compañía</th>
          <th class="px-4 py-3">Fecha</th>
          <th class="px-4 py-3">Cliente</th>
          <th class="px-4 py-3">Asesor</th>
          <th class="px-4 py-3">Tipo SIM</th>
          <th class="px-4 py-3">Plan</th>
          <th class="px-4 py-3">Estado</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($filas as $r): ?>
          <tr class="hover:bg-slate-50" data-id="<?= (int) $r['id'] ?>">
            <td class="px-4 py-3 font-medium text-slate-800"><a class="text-indigo-600 hover:underline" href="<?= url('pospago/detalle/' . (int) $r['id']) ?>"><?= sprintf('POS-%06d', $r['id']) ?></a></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['numero_asignado'] ?? '—') ?></td>
            <td class="px-4 py-3"><?= badgeCompania($r['compania_original'] ?? null) ?></td>
            <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars(date('d/m/Y', strtotime($r['fecha_creacion']))) ?></td>
            <td class="px-4 py-3 text-slate-700"><?= htmlspecialchars($r['nombre_completo']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['asesor_nombre']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($etSim[$r['tipo_sim']] ?? $r['tipo_sim']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['plan_nombre']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= $r['estado'] === 'REALIZADA' ? 'Realizada' : 'Revisión' ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($filas)): ?>
          <tr><td colspan="9" class="px-4 py-6 text-center text-slate-400">Todas las solicitudes ya tienen ICC.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($paginas > 1): ?>
    <div class="flex items-center justify-between mt-4 text-sm">
      <span class="text-slate-500">Página <?= $pagina ?> de <?= $paginas ?></span>
      <div class="flex gap-2">
        <?php $base = url('icc/index') . $qs; ?>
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
  // Búsqueda dinámica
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
    form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(temporizador); buscar(); });
  })();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
