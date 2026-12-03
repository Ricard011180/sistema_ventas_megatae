<?php require __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/_tabs.php'; ?>
<?php
  $queryFiltros = http_build_query(array_filter($filtros, function ($v) { return $v !== '' && $v !== null; }));
  $inp = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';
  $badge = function ($e) use ($etiquetas) {
      $c = ['REALIZADA' => 'bg-green-100 text-green-700', 'RECHAZADA' => 'bg-red-100 text-red-700'][$e] ?? 'bg-amber-100 text-amber-700';
      return '<span class="inline-block px-2 py-1 rounded-full text-xs font-semibold ' . $c . '">' . htmlspecialchars($etiquetas['estado'][$e] ?? $e) . '</span>';
  };
?>

<div class="flex items-center justify-between mb-6">
  <h2 class="text-2xl font-bold text-slate-800">Reporte de Pospago</h2>
  <a href="<?= url('reporte/exportarPospago') ?><?= $queryFiltros ? '&' . $queryFiltros : '' ?>"
     class="bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Descargar Excel" aria-label="Descargar Excel"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Descargar Excel</span></a>
</div>

<form method="GET" action="<?= URLROOT ?>/index.php" class="bg-white rounded-2xl shadow p-4 mb-6 grid grid-cols-2 md:grid-cols-5 gap-3 items-end">
  <input type="hidden" name="url" value="reporte/pospago">
  <input type="hidden" name="buscar" value="1">
  <div><label class="block text-xs font-medium text-slate-500 mb-1">Desde</label>
    <input type="date" name="fecha_desde" value="<?= htmlspecialchars($filtros['fecha_desde']) ?>" class="<?= $inp ?>"></div>
  <div><label class="block text-xs font-medium text-slate-500 mb-1">Hasta</label>
    <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($filtros['fecha_hasta']) ?>" class="<?= $inp ?>"></div>
  <div><label class="block text-xs font-medium text-slate-500 mb-1">Estado</label>
    <select name="estado" class="<?= $inp ?>"><option value="">Todos</option>
      <?php foreach ($etiquetas['estado'] as $k => $t): ?><option value="<?= $k ?>" <?= $filtros['estado'] === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
    </select></div>
  <div><label class="block text-xs font-medium text-slate-500 mb-1">Trámite</label>
    <select name="tipo_tramite" class="<?= $inp ?>"><option value="">Todos</option>
      <?php foreach (['PORTABILIDAD', 'PREPAGO'] as $k): ?><option value="<?= $k ?>" <?= $filtros['tipo_tramite'] === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach; ?>
    </select></div>
  <div><label class="block text-xs font-medium text-slate-500 mb-1">Vendedor</label>
    <select name="asesor_id" class="<?= $inp ?>"><option value="">Todos</option>
      <?php foreach ($vendedores as $v): ?><option value="<?= (int) $v['asesor_id'] ?>" <?= (string) $filtros['asesor_id'] === (string) $v['asesor_id'] ? 'selected' : '' ?>><?= htmlspecialchars($v['asesor_nombre']) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-span-2 md:col-span-5 flex justify-end gap-3 pt-1">
    <a href="<?= url('reporte/pospago') ?>" class="font-medium text-slate-600 hover:text-slate-800 transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-800" title="Limpiar filtros" aria-label="Limpiar filtros"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" stroke-linecap="round"/></svg><span>Limpiar filtros</span></a>
    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Filtrar" aria-label="Filtrar"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8L3 5z" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Filtrar</span></button>
  </div>
</form>

<?php if (!$haBuscado): ?>
  <div class="bg-white rounded-2xl shadow p-10 text-center">
    <p class="text-slate-500 text-sm">Aplica los filtros y presiona <strong>"Filtrar"</strong> para ver el reporte. El botón <strong>Descargar Excel</strong> usa los mismos filtros (sin filtros baja todo).</p>
  </div>
<?php else: ?>
  <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <?php foreach ([['Total', $totales['total'], 'text-slate-800'], ['En revisión', $totales['revision'], 'text-amber-600'],
                    ['Realizadas', $totales['realizadas'], 'text-green-600'], ['Rechazadas', $totales['rechazadas'], 'text-red-600'],
                    ['Exitosas', $totales['exitosas'], 'text-emerald-700']] as $c): ?>
      <div class="bg-white rounded-2xl shadow p-5">
        <p class="text-xs text-slate-400 uppercase font-semibold"><?= $c[0] ?></p>
        <p class="text-3xl font-bold mt-1 <?= $c[2] ?>"><?= (int) $c[1] ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="bg-white rounded-2xl shadow overflow-x-auto mb-8">
    <div class="px-4 py-3 border-b border-slate-100"><h3 class="font-semibold text-slate-700 text-sm">Por vendedor</h3></div>
    <table class="min-w-full text-sm whitespace-nowrap">
      <thead class="bg-slate-800 text-slate-200 text-left"><tr>
        <th class="px-4 py-3">Vendedor</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-right">Revisión</th>
        <th class="px-4 py-3 text-right">Realizadas</th><th class="px-4 py-3 text-right">Rechazadas</th>
        <th class="px-4 py-3 text-right">Exitosas</th><th class="px-4 py-3 text-right">Comisión</th></tr></thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($porVendedor as $f): ?>
          <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($f['asesor_nombre']) ?></td>
            <td class="px-4 py-3 text-right"><?= (int) $f['total'] ?></td>
            <td class="px-4 py-3 text-right text-amber-600"><?= (int) $f['revision'] ?></td>
            <td class="px-4 py-3 text-right text-green-700"><?= (int) $f['realizadas'] ?></td>
            <td class="px-4 py-3 text-right text-red-600"><?= (int) $f['rechazadas'] ?></td>
            <td class="px-4 py-3 text-right text-emerald-700 font-medium"><?= (int) $f['exitosas'] ?></td>
            <td class="px-4 py-3 text-right font-medium text-green-700">$<?= number_format((float) $f['comision'], 2) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($porVendedor)): ?>
          <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">No hay solicitudes con estos filtros.</td></tr>
        <?php else: ?>
          <tr class="bg-slate-50 font-semibold"><td class="px-4 py-3">Total</td>
            <td class="px-4 py-3 text-right"><?= (int) $totales['total'] ?></td><td class="px-4 py-3 text-right"><?= (int) $totales['revision'] ?></td>
            <td class="px-4 py-3 text-right"><?= (int) $totales['realizadas'] ?></td><td class="px-4 py-3 text-right"><?= (int) $totales['rechazadas'] ?></td>
            <td class="px-4 py-3 text-right"><?= (int) $totales['exitosas'] ?></td>
            <td class="px-4 py-3 text-right text-green-700">$<?= number_format((float) $totales['comision'], 2) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="bg-white rounded-2xl shadow overflow-x-auto">
    <div class="px-4 py-3 border-b border-slate-100"><h3 class="font-semibold text-slate-700 text-sm">Detalle de solicitudes (<?= count($detalle) ?>)</h3></div>
    <table class="min-w-full text-sm whitespace-nowrap">
      <thead class="bg-slate-800 text-slate-200 text-left"><tr>
        <th class="px-4 py-3">ID</th><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Estado</th><th class="px-4 py-3">Vendedor</th>
        <th class="px-4 py-3">Cliente</th><th class="px-4 py-3">Trámite</th><th class="px-4 py-3">Plan</th>
        <th class="px-4 py-3 text-right">Comisión</th><th class="px-4 py-3">Número</th></tr></thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($detalle as $f): ?>
          <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 font-semibold text-slate-800">POS-<?= str_pad((string) $f['id'], 6, '0', STR_PAD_LEFT) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars(date('d/m/Y', strtotime($f['fecha_creacion']))) ?></td>
            <td class="px-4 py-3"><?= $badge($f['estado']) ?><?php if ($f['motivo_rechazo']): ?> <span class="text-xs text-slate-500"><?= htmlspecialchars($etiquetas['motivo'][$f['motivo_rechazo']] ?? '') ?></span><?php endif; ?></td>
            <td class="px-4 py-3 text-slate-700"><?= htmlspecialchars($f['asesor_nombre']) ?></td>
            <td class="px-4 py-3 text-slate-700"><?= htmlspecialchars($f['nombre_completo']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($f['tipo_tramite']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($f['plan_nombre']) ?></td>
            <td class="px-4 py-3 text-right text-green-700">$<?= number_format((float) $f['plan_comision'], 2) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars((string) ($f['numero_asignado'] ?: $f['numero_a_portar'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($detalle)): ?><tr><td colspan="9" class="px-4 py-6 text-center text-slate-400">Sin resultados.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
