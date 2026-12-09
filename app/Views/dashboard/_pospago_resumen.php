<?php /* Resumen de Pospago para el panel de ADMIN / ENCARGADO. Requiere $pospagoFilas y $pospagoFiltros */ ?>
<?php
  $totR = 0; $totE = 0;
  foreach ($pospagoFilas as $r) { $totR += (int) $r['realizados']; $totE += (int) $r['exitosos']; }
  $pctN = function ($e, $r) { return $r > 0 ? (int) round($e * 100 / $r) : null; };
  $hayPeriodo = $pospagoFiltros['desde'] !== '' || $pospagoFiltros['hasta'] !== '';
  $hayFiltro = $hayPeriodo || $pospagoFiltros['vendedor'] !== '';
  // Filtros del resumen de eSIM: se conservan al filtrar este resumen
  $esimParams = array_filter(['e_desde' => $esimFiltros['desde'] ?? '', 'e_hasta' => $esimFiltros['hasta'] ?? '',
                               'e_vendedor' => $esimFiltros['vendedor'] ?? ''], 'strlen');
  $esimQs = $esimParams ? '&' . http_build_query($esimParams) : '';
  $campoFecha = 'w-[9.5rem] rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';
  $pctTotal = $pctN($totE, $totR);
?>
<section class="bg-white rounded-2xl shadow mb-8 overflow-hidden">

  <!-- Encabezado: título + periodo -->
  <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 px-5 sm:px-6 py-5 border-b border-slate-100">
    <div class="flex items-start gap-3">
      <span class="shrink-0 w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="w-5 h-5" aria-hidden="true"><rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2" stroke-linecap="round"/></svg>
      </span>
      <div>
        <h3 class="text-lg font-semibold text-slate-800 leading-tight">Pospago · Trámites por vendedor</h3>
        <p class="text-sm text-slate-500 mt-0.5">
          Trámites realizados por vendedor<?= $hayPeriodo ? ' en el periodo elegido (por fecha en que se marcaron Realizada)' : '' ?>.
        </p>
      </div>
    </div>

    <form method="GET" action="<?= url('dashboard/index') ?>" class="flex flex-wrap items-center gap-2">
      <input type="hidden" name="url" value="dashboard/index">
      <?php foreach ($esimParams as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= htmlspecialchars($v) ?>"><?php endforeach; ?>
      <select name="vendedor" onchange="this.form.submit()" aria-label="Vendedor"
        class="max-w-[13rem] rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <option value="">Todos los vendedores</option>
        <?php foreach ($pospagoVendedores as $id => $nom): ?>
          <option value="<?= htmlspecialchars($id) ?>" <?= (string) $id === $pospagoFiltros['vendedor'] ? 'selected' : '' ?>><?= htmlspecialchars($nom) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="text-xs font-medium uppercase tracking-wide text-slate-400 mr-1">Periodo</span>
      <input type="date" name="desde" value="<?= htmlspecialchars($pospagoFiltros['desde']) ?>" onchange="this.form.submit()" aria-label="Desde" class="<?= $campoFecha ?>">
      <span class="text-slate-400" aria-hidden="true">→</span>
      <input type="date" name="hasta" value="<?= htmlspecialchars($pospagoFiltros['hasta']) ?>" onchange="this.form.submit()" aria-label="Hasta" class="<?= $campoFecha ?>">
      <?php if ($hayFiltro): ?>
        <a href="<?= url('dashboard/index') ?><?= $esimQs ?>" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Quitar filtro" aria-label="Quitar filtro">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" stroke-linecap="round"/></svg>
        </a>
      <?php endif; ?>
      <noscript><button class="bg-indigo-600 text-white text-sm font-medium rounded-lg px-4 py-2">Filtrar</button></noscript>
    </form>
  </div>

  <!-- Cifras -->
  <dl class="grid grid-cols-1 sm:grid-cols-3 border-b border-slate-100 [&>div]:px-5 [&>div]:sm:px-6 [&>div]:py-4">
    <div class="border-b sm:border-b-0 sm:border-r border-slate-100">
      <dt class="text-xs font-medium text-slate-500">Trámites realizados</dt>
      <dd class="mt-1 text-2xl font-bold text-slate-800"><?= $totR ?></dd>
      <dd class="text-xs text-slate-400">en el periodo</dd>
    </div>
    <div class="border-b sm:border-b-0 sm:border-r border-slate-100">
      <dt class="text-xs font-medium text-slate-500 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-green-500"></span>Exitosos</dt>
      <dd class="mt-1 text-2xl font-bold text-green-600"><?= $totE ?>
        <?php if ($pctTotal !== null): ?><span class="ml-1 text-sm font-medium text-slate-400"><?= $pctTotal ?>%</span><?php endif; ?>
      </dd>
      <dd class="text-xs text-slate-400">Realizada + Estatus + Vinculadas + SNS + llamada ACTIVA</dd>
    </div>
    <div>
      <dt class="text-xs font-medium text-slate-500">Vendedores con trámites</dt>
      <dd class="mt-1 text-2xl font-bold text-slate-800"><?= count($pospagoFilas) ?></dd>
      <dd class="text-xs text-slate-400">con al menos un trámite realizado</dd>
    </div>
  </dl>

  <!-- Detalle por vendedor -->
  <div class="overflow-x-auto">
    <table class="min-w-full text-sm whitespace-nowrap">
      <thead class="bg-slate-50 text-left">
        <tr>
          <th class="px-5 sm:px-6 py-3">Vendedor</th>
          <th class="px-4 py-3 text-right">Realizados</th>
          <th class="px-4 py-3 text-right">Exitosos</th>
          <th class="px-5 sm:px-6 py-3 w-[34%]">% exitosos</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($pospagoFilas as $r):
            $p = $pctN((int) $r['exitosos'], (int) $r['realizados']); ?>
          <tr class="hover:bg-slate-50">
            <td class="px-5 sm:px-6 py-3 font-medium text-slate-800"><?= htmlspecialchars($r['asesor_nombre']) ?></td>
            <td class="px-4 py-3 text-right text-slate-700"><?= (int) $r['realizados'] ?></td>
            <td class="px-4 py-3 text-right text-green-700 font-medium"><?= (int) $r['exitosos'] ?></td>
            <td class="px-5 sm:px-6 py-3">
              <div class="flex items-center gap-3">
                <div class="h-2 flex-1 max-w-[14rem] overflow-hidden rounded-full bg-slate-100">
                  <span class="block h-full rounded-full bg-green-500" style="width:<?= (int) $p ?>%"></span>
                </div>
                <span class="w-10 text-right text-slate-500"><?= $p === null ? '—' : $p . '%' ?></span>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($pospagoFilas)): ?>
          <tr><td colspan="4" class="px-6 py-8 text-center text-slate-400">No hay trámites realizados en este periodo.</td></tr>
        <?php elseif (count($pospagoFilas) > 1): ?>
          <tr class="bg-slate-50 font-semibold">
            <td class="px-5 sm:px-6 py-3 text-slate-800">Total</td>
            <td class="px-4 py-3 text-right"><?= $totR ?></td>
            <td class="px-4 py-3 text-right text-green-700"><?= $totE ?></td>
            <td class="px-5 sm:px-6 py-3 text-slate-500"><?= $pctTotal === null ? '—' : $pctTotal . '%' ?></td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
