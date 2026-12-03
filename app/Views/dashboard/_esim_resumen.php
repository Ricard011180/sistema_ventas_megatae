<?php /* Resumen de ventas eSIM para el panel de ADMIN / ENCARGADO. Requiere $esimFilas y $esimFiltros */ ?>
<section class="mt-10">
<?php
  $tP = $tE = $tR = 0;
  foreach ($esimFilas as $r) { $tP += (int) $r['pendientes']; $tE += (int) $r['exitosas']; $tR += (int) $r['rechazadas']; }
  $tT = $tP + $tE + $tR;
  $hayFiltroE = $esimFiltros['desde'] !== '' || $esimFiltros['hasta'] !== '';
  $pospagoQs = (!empty($pospagoFiltros['desde']) ? '&desde=' . urlencode($pospagoFiltros['desde']) : '')
             . (!empty($pospagoFiltros['hasta']) ? '&hasta=' . urlencode($pospagoFiltros['hasta']) : '');
?>
<div class="flex items-center justify-between mb-6 gap-4 flex-wrap">
  <div>
    <h3 class="text-xl font-bold text-slate-800">eSIM · Resumen de ventas</h3>
    <p class="text-sm text-slate-500 mt-1">Pendientes, exitosas y rechazadas por vendedor<?= $hayFiltroE ? ' en el periodo elegido (por fecha de venta)' : '' ?>.</p>
  </div>
  <form method="GET" action="<?= url('dashboard/index') ?>" class="flex flex-col sm:flex-row sm:items-end gap-2 w-full sm:w-auto">
    <input type="hidden" name="url" value="dashboard/index">
    <?php if (!empty($pospagoFiltros['desde'])): ?><input type="hidden" name="desde" value="<?= htmlspecialchars($pospagoFiltros['desde']) ?>"><?php endif; ?>
    <?php if (!empty($pospagoFiltros['hasta'])): ?><input type="hidden" name="hasta" value="<?= htmlspecialchars($pospagoFiltros['hasta']) ?>"><?php endif; ?>
    <div>
      <label class="block text-xs text-slate-500 mb-1">Desde</label>
      <input type="date" name="e_desde" value="<?= htmlspecialchars($esimFiltros['desde']) ?>" onchange="this.form.submit()"
             class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    </div>
    <div>
      <label class="block text-xs text-slate-500 mb-1">Hasta</label>
      <input type="date" name="e_hasta" value="<?= htmlspecialchars($esimFiltros['hasta']) ?>" onchange="this.form.submit()"
             class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    </div>
    <?php if ($hayFiltroE): ?>
      <a href="<?= url('dashboard/index') ?><?= $pospagoQs ?>" class="text-slate-600 hover:text-slate-800 inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-800" title="Quitar filtro" aria-label="Quitar filtro"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" stroke-linecap="round"/></svg><span>Quitar filtro</span></a>
    <?php endif; ?>
    <noscript><button class="bg-indigo-600 text-white text-sm font-medium rounded-lg px-4 py-2">Filtrar</button></noscript>
  </form>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6 text-sm">
  <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Ventas eSIM</p><p class="text-3xl font-bold text-slate-800"><?= $tT ?></p></div>
  <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Pendientes</p><p class="text-3xl font-bold text-amber-600"><?= $tP ?></p>
    <p class="text-xs text-slate-400 mt-1">Incluye por validar</p></div>
  <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Exitosas</p><p class="text-3xl font-bold text-green-600"><?= $tE ?></p></div>
  <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Rechazadas</p><p class="text-3xl font-bold text-red-600"><?= $tR ?></p></div>
</div>

<div class="bg-white rounded-2xl shadow overflow-x-auto">
  <table class="min-w-full text-sm whitespace-nowrap">
    <thead class="bg-slate-800 text-slate-200 text-left">
      <tr>
        <th class="px-4 py-3">Vendedor</th>
        <th class="px-4 py-3 text-right">Pendientes</th>
        <th class="px-4 py-3 text-right">Exitosas</th>
        <th class="px-4 py-3 text-right">Rechazadas</th>
        <th class="px-4 py-3 text-right">Total</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($esimFilas as $r): ?>
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($r['asesor']) ?></td>
          <td class="px-4 py-3 text-right text-amber-600"><?= (int) $r['pendientes'] ?></td>
          <td class="px-4 py-3 text-right text-green-700 font-medium"><?= (int) $r['exitosas'] ?></td>
          <td class="px-4 py-3 text-right text-red-600"><?= (int) $r['rechazadas'] ?></td>
          <td class="px-4 py-3 text-right text-slate-700"><?= (int) $r['total'] ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($esimFilas)): ?>
        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">No hay ventas de eSIM en este periodo.</td></tr>
      <?php else: ?>
        <tr class="bg-slate-50 font-semibold">
          <td class="px-4 py-3 text-slate-800">Total</td>
          <td class="px-4 py-3 text-right text-amber-600"><?= $tP ?></td>
          <td class="px-4 py-3 text-right text-green-700"><?= $tE ?></td>
          <td class="px-4 py-3 text-right text-red-600"><?= $tR ?></td>
          <td class="px-4 py-3 text-right"><?= $tT ?></td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
</section>
