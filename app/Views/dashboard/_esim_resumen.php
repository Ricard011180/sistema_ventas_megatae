<?php /* Resumen de ventas eSIM para el panel de ADMIN / ENCARGADO. Requiere $esimFilas y $esimFiltros */ ?>
<?php
  $tP = $tE = $tR = 0;
  foreach ($esimFilas as $r) { $tP += (int) $r['pendientes']; $tE += (int) $r['exitosas']; $tR += (int) $r['rechazadas']; }
  $tT = $tP + $tE + $tR;
  $hayPeriodoE = $esimFiltros['desde'] !== '' || $esimFiltros['hasta'] !== '';
  $hayFiltroE = $hayPeriodoE || $esimFiltros['vendedor'] !== '';
  // Filtros del resumen de Pospago: se conservan al filtrar este resumen
  $pospagoParams = array_filter(['desde' => $pospagoFiltros['desde'] ?? '', 'hasta' => $pospagoFiltros['hasta'] ?? '',
                                  'vendedor' => $pospagoFiltros['vendedor'] ?? ''], 'strlen');
  $pospagoQs = $pospagoParams ? '&' . http_build_query($pospagoParams) : '';
  $pctE = function ($n, $t) { return $t > 0 ? round($n * 100 / $t) : 0; };
  $campoFecha = 'w-[9.5rem] rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';
?>
<section class="bg-white rounded-2xl shadow mb-8 overflow-hidden">

  <!-- Encabezado: título + periodo -->
  <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 px-5 sm:px-6 py-5 border-b border-slate-100">
    <div class="flex items-start gap-3">
      <span class="shrink-0 w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="w-5 h-5" aria-hidden="true"><path d="M7 3h7l4 4v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z" stroke-linejoin="round"/><rect x="9" y="11" width="6" height="6" rx="1"/></svg>
      </span>
      <div>
        <h3 class="text-lg font-semibold text-slate-800 leading-tight">eSIM · Resumen de ventas</h3>
        <p class="text-sm text-slate-500 mt-0.5">
          Pendientes, exitosas y rechazadas por vendedor<?= $hayPeriodoE ? ' en el periodo elegido (por fecha de venta)' : '' ?>.
        </p>
      </div>
    </div>

    <form method="GET" action="<?= url('dashboard/index') ?>" class="flex flex-wrap items-center gap-2">
      <input type="hidden" name="url" value="dashboard/index">
      <?php foreach ($pospagoParams as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= htmlspecialchars($v) ?>"><?php endforeach; ?>
      <select name="e_vendedor" onchange="this.form.submit()" aria-label="Vendedor"
        class="max-w-[13rem] rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <option value="">Todos los vendedores</option>
        <?php foreach ($esimVendedores as $nom): ?>
          <option value="<?= htmlspecialchars($nom) ?>" <?= (string) $nom === $esimFiltros['vendedor'] ? 'selected' : '' ?>><?= htmlspecialchars($nom) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="text-xs font-medium uppercase tracking-wide text-slate-400 mr-1">Periodo</span>
      <input type="date" name="e_desde" value="<?= htmlspecialchars($esimFiltros['desde']) ?>" onchange="this.form.submit()" aria-label="Desde" class="<?= $campoFecha ?>">
      <span class="text-slate-400" aria-hidden="true">→</span>
      <input type="date" name="e_hasta" value="<?= htmlspecialchars($esimFiltros['hasta']) ?>" onchange="this.form.submit()" aria-label="Hasta" class="<?= $campoFecha ?>">
      <?php if ($hayFiltroE): ?>
        <a href="<?= url('dashboard/index') ?><?= $pospagoQs ?>" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Quitar filtro" aria-label="Quitar filtro">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" stroke-linecap="round"/></svg>
        </a>
      <?php endif; ?>
      <noscript><button class="bg-indigo-600 text-white text-sm font-medium rounded-lg px-4 py-2">Filtrar</button></noscript>
    </form>
  </div>

  <!-- Cifras -->
  <dl class="grid grid-cols-2 lg:grid-cols-4 divide-slate-100 border-b border-slate-100 [&>div]:px-5 [&>div]:sm:px-6 [&>div]:py-4">
    <div class="border-r border-slate-100">
      <dt class="text-xs font-medium text-slate-500">Ventas eSIM</dt>
      <dd class="mt-1 text-2xl font-bold text-slate-800"><?= $tT ?></dd>
      <dd class="text-xs text-slate-400">en el periodo</dd>
    </div>
    <div class="lg:border-r border-slate-100">
      <dt class="text-xs font-medium text-slate-500 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Pendientes</dt>
      <dd class="mt-1 text-2xl font-bold text-amber-600"><?= $tP ?></dd>
      <dd class="text-xs text-slate-400"><?= $pctE($tP, $tT) ?>% del total</dd>
    </div>
    <div class="border-r border-t lg:border-t-0 border-slate-100">
      <dt class="text-xs font-medium text-slate-500 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-green-500"></span>Exitosas</dt>
      <dd class="mt-1 text-2xl font-bold text-green-600"><?= $tE ?></dd>
      <dd class="text-xs text-slate-400"><?= $pctE($tE, $tT) ?>% del total</dd>
    </div>
    <div class="border-t lg:border-t-0 border-slate-100">
      <dt class="text-xs font-medium text-slate-500 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-red-500"></span>Rechazadas</dt>
      <dd class="mt-1 text-2xl font-bold text-red-600"><?= $tR ?></dd>
      <dd class="text-xs text-slate-400"><?= $pctE($tR, $tT) ?>% del total</dd>
    </div>
  </dl>

  <!-- Detalle por vendedor -->
  <div class="overflow-x-auto">
    <table class="min-w-full text-sm whitespace-nowrap">
      <thead class="bg-slate-50 text-left">
        <tr>
          <th class="px-5 sm:px-6 py-3">Vendedor</th>
          <th class="px-4 py-3 w-[28%] hidden md:table-cell">Distribución</th>
          <th class="px-4 py-3 text-right">Pendientes</th>
          <th class="px-4 py-3 text-right">Exitosas</th>
          <th class="px-4 py-3 text-right">Rechazadas</th>
          <th class="px-5 sm:px-6 py-3 text-right">Total</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($esimFilas as $r):
            $t = (int) $r['total']; ?>
          <tr class="hover:bg-slate-50">
            <td class="px-5 sm:px-6 py-3 font-medium text-slate-800"><?= htmlspecialchars($r['asesor']) ?></td>
            <td class="px-4 py-3 hidden md:table-cell">
              <div class="flex h-2 w-full max-w-xs overflow-hidden rounded-full bg-slate-100"
                   title="Pendientes <?= (int) $r['pendientes'] ?> · Exitosas <?= (int) $r['exitosas'] ?> · Rechazadas <?= (int) $r['rechazadas'] ?>">
                <span class="bg-green-500" style="width:<?= $pctE((int) $r['exitosas'], $t) ?>%"></span>
                <span class="bg-amber-400" style="width:<?= $pctE((int) $r['pendientes'], $t) ?>%"></span>
                <span class="bg-red-400" style="width:<?= $pctE((int) $r['rechazadas'], $t) ?>%"></span>
              </div>
            </td>
            <td class="px-4 py-3 text-right text-amber-600"><?= (int) $r['pendientes'] ?></td>
            <td class="px-4 py-3 text-right text-green-700 font-medium"><?= (int) $r['exitosas'] ?></td>
            <td class="px-4 py-3 text-right text-red-600"><?= (int) $r['rechazadas'] ?></td>
            <td class="px-5 sm:px-6 py-3 text-right font-semibold text-slate-800"><?= $t ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($esimFilas)): ?>
          <tr><td colspan="6" class="px-6 py-8 text-center text-slate-400">No hay ventas de eSIM en este periodo.</td></tr>
        <?php elseif (count($esimFilas) > 1): ?>
          <tr class="bg-slate-50 font-semibold">
            <td class="px-5 sm:px-6 py-3 text-slate-800">Total</td>
            <td class="px-4 py-3 hidden md:table-cell"></td>
            <td class="px-4 py-3 text-right text-amber-600"><?= $tP ?></td>
            <td class="px-4 py-3 text-right text-green-700"><?= $tE ?></td>
            <td class="px-4 py-3 text-right text-red-600"><?= $tR ?></td>
            <td class="px-5 sm:px-6 py-3 text-right text-slate-800"><?= $tT ?></td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
