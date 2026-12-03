<?php require __DIR__ . '/../layout/header.php'; ?>
<?php
  $totR = 0; $totE = 0;
  foreach ($filas as $r) { $totR += (int) $r['realizados']; $totE += (int) $r['exitosos']; }
  $pct = function ($e, $r) { return $r > 0 ? round($e * 100 / $r) . '%' : '—'; };
  $hayFiltro = $filtros['desde'] !== '' || $filtros['hasta'] !== '';
?>

<div class="flex items-center justify-between mb-6 gap-4 flex-wrap">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Pospago · Dashboard</h2>
    <p class="text-sm text-slate-500 mt-1">Trámites realizados por vendedor<?= $hayFiltro ? ' en el periodo elegido (por fecha en que se marcaron Realizada)' : '' ?>.</p>
  </div>

  <form method="GET" action="<?= url('pospago/dashboard') ?>" class="flex flex-col sm:flex-row sm:items-end gap-2 w-full sm:w-auto">
    <input type="hidden" name="url" value="pospago/dashboard">
    <div>
      <label class="block text-xs text-slate-500 mb-1">Desde</label>
      <input type="date" name="desde" value="<?= htmlspecialchars($filtros['desde']) ?>" onchange="this.form.submit()"
             class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    </div>
    <div>
      <label class="block text-xs text-slate-500 mb-1">Hasta</label>
      <input type="date" name="hasta" value="<?= htmlspecialchars($filtros['hasta']) ?>" onchange="this.form.submit()"
             class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    </div>
    <?php if ($hayFiltro): ?>
      <a href="<?= url('pospago/dashboard') ?>" class="text-slate-600 hover:text-slate-800 inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-800" title="Quitar filtro" aria-label="Quitar filtro"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" stroke-linecap="round"/></svg><span>Quitar filtro</span></a>
    <?php endif; ?>
    <noscript><button class="bg-indigo-600 text-white text-sm font-medium rounded-lg px-4 py-2">Filtrar</button></noscript>
  </form>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6 text-sm">
  <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Trámites realizados</p><p class="text-3xl font-bold text-slate-800"><?= $totR ?></p></div>
  <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Exitosos</p><p class="text-3xl font-bold text-green-600"><?= $totE ?></p>
    <p class="text-xs text-slate-400 mt-1">Realizada + SNS Movistar + llamada ACTIVA</p></div>
  <div class="bg-white rounded-xl shadow p-4"><p class="text-slate-500">Vendedores con trámites</p><p class="text-3xl font-bold text-slate-800"><?= count($filas) ?></p></div>
</div>

<div class="bg-white rounded-2xl shadow overflow-x-auto">
  <table class="min-w-full text-sm whitespace-nowrap">
    <thead class="bg-slate-800 text-slate-200 text-left">
      <tr>
        <th class="px-4 py-3">Vendedor</th>
        <th class="px-4 py-3 text-right">Realizados</th>
        <th class="px-4 py-3 text-right">Exitosos</th>
        <th class="px-4 py-3 text-right">% exitosos</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($filas as $r): ?>
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($r['asesor_nombre']) ?></td>
          <td class="px-4 py-3 text-right text-slate-700"><?= (int) $r['realizados'] ?></td>
          <td class="px-4 py-3 text-right text-green-700 font-medium"><?= (int) $r['exitosos'] ?></td>
          <td class="px-4 py-3 text-right text-slate-500"><?= $pct((int) $r['exitosos'], (int) $r['realizados']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($filas)): ?>
        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No hay trámites realizados en este periodo.</td></tr>
      <?php else: ?>
        <tr class="bg-slate-50 font-semibold">
          <td class="px-4 py-3 text-slate-800">Total</td>
          <td class="px-4 py-3 text-right"><?= $totR ?></td>
          <td class="px-4 py-3 text-right text-green-700"><?= $totE ?></td>
          <td class="px-4 py-3 text-right text-slate-500"><?= $pct($totE, $totR) ?></td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
