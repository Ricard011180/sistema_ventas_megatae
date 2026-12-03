<?php require __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/_tabs.php'; ?>

<?php $queryFiltros = http_build_query(array_filter($filtros)); ?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Reporte de ventas eSIM</h2>
  </div>

  <a href="<?= url('reporte/exportarVentas') ?><?= $queryFiltros ? '&' . $queryFiltros : '' ?>"
     class="bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Descargar Excel" aria-label="Descargar Excel"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 3v12m0 0l-4-4m4 4l4-4" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Descargar Excel</span></a>
</div>

<!-- ===================== Filtros ===================== -->
<!-- Formulario GET clásico: como el router usa index.php?url=..., hay
     que mandar "url" como campo oculto porque un formulario GET
     reemplaza el query string de "action" por sus propios campos. -->
<form method="GET" action="<?= URLROOT ?>/index.php"
      class="bg-white rounded-2xl shadow p-4 mb-6 grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
  <input type="hidden" name="url" value="reporte/ventas">
  <input type="hidden" name="buscar" value="1">

  <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Desde</label>
    <input type="date" name="fecha_desde" value="<?= htmlspecialchars($filtros['fecha_desde']) ?>"
           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                  focus:outline-none focus:ring-2 focus:ring-indigo-500">
  </div>

  <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Hasta</label>
    <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($filtros['fecha_hasta']) ?>"
           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                  focus:outline-none focus:ring-2 focus:ring-indigo-500">
  </div>

  <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Estatus</label>
    <select name="estatus"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                   focus:outline-none focus:ring-2 focus:ring-indigo-500">
      <option value="">Todos</option>
      <?php foreach (['PENDIENTE' => 'Pendiente', 'EXITOSO' => 'Exitoso', 'RECHAZADO' => 'Rechazado'] as $valor => $etiqueta): ?>
        <option value="<?= $valor ?>" <?= $filtros['estatus'] === $valor ? 'selected' : '' ?>><?= $etiqueta ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Producto</label>
    <select name="producto"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                   focus:outline-none focus:ring-2 focus:ring-indigo-500">
      <option value="">Todos</option>
      <?php foreach (['PUNTO', 'PREPAGO', 'PORTABILIDAD'] as $opcion): ?>
        <option value="<?= $opcion ?>" <?= $filtros['producto'] === $opcion ? 'selected' : '' ?>><?= $opcion ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Compañía</label>
    <select name="compania"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                   focus:outline-none focus:ring-2 focus:ring-indigo-500">
      <option value="">Todas</option>
      <?php foreach ($companias as $c): ?>
        <option value="<?= htmlspecialchars($c['compania']) ?>" <?= $filtros['compania'] === $c['compania'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($c['compania']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>

  <div>
    <label class="block text-xs font-medium text-slate-500 mb-1">Tipo de venta</label>
    <select name="tipo_venta"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                   focus:outline-none focus:ring-2 focus:ring-indigo-500">
      <option value="">Todos</option>
      <option value="PUBLICIDAD" <?= $filtros['tipo_venta'] === 'PUBLICIDAD' ? 'selected' : '' ?>>PUBLICIDAD</option>
      <option value="ORGANICO" <?= $filtros['tipo_venta'] === 'ORGANICO' ? 'selected' : '' ?>>ORGANICO</option>
      <option value="EVENTO" <?= $filtros['tipo_venta'] === 'EVENTO' ? 'selected' : '' ?>>EVENTO</option>
    </select>
  </div>

  <div class="col-span-2 md:col-span-6 flex justify-end gap-3 pt-1">
    <a href="<?= url('reporte/ventas') ?>" class="font-medium text-slate-600 hover:text-slate-800 transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-800" title="Limpiar filtros" aria-label="Limpiar filtros"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" stroke-linecap="round"/></svg><span>Limpiar filtros</span></a>
    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Filtrar" aria-label="Filtrar"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8L3 5z" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Filtrar</span></button>
  </div>
</form>

<!-- ===================== Resultados: solo después de filtrar ===================== -->
<?php if (!$haBuscado): ?>

  <div class="bg-white rounded-2xl shadow p-10 text-center">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="1.5" class="w-10 h-10 mx-auto text-slate-300 mb-3">
      <path d="M3 4h18M6 4v16l6-4 6 4V4" stroke-linecap="round" stroke-linejoin="round"></path>
    </svg>
    <p class="text-slate-500 text-sm">Aplica los filtros de arriba y presiona <strong>"Filtrar"</strong> para ver el reporte.</p>
  </div>

<?php else: ?>

  <!-- ===================== Resumen general ===================== -->
  <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl shadow p-5">
      <p class="text-xs text-slate-400 uppercase font-semibold">Total de ventas</p>
      <p class="text-3xl font-bold text-slate-800 mt-1"><?= $totales['total_ventas'] ?></p>
    </div>
    <div class="bg-white rounded-2xl shadow p-5">
      <p class="text-xs text-slate-400 uppercase font-semibold">Suma precio</p>
      <p class="text-3xl font-bold text-slate-800 mt-1">$<?= number_format($totales['suma_precio'], 2) ?></p>
    </div>
    <div class="bg-white rounded-2xl shadow p-5">
      <p class="text-xs text-slate-400 uppercase font-semibold">Suma recarga</p>
      <p class="text-3xl font-bold text-slate-800 mt-1">$<?= number_format($totales['suma_recarga'], 2) ?></p>
    </div>
    <div class="bg-white rounded-2xl shadow p-5">
      <p class="text-xs text-slate-400 uppercase font-semibold">Comisión</p>
      <p class="text-3xl font-bold text-green-600 mt-1">$<?= number_format($totales['utilidad'], 2) ?></p>
    </div>
  </div>

  <!-- ===================== Ventas y utilidad por vendedor ===================== -->
  <div class="bg-white rounded-2xl shadow overflow-hidden mb-8">
    <div class="px-4 py-3 border-b border-slate-100">
      <h3 class="font-semibold text-slate-700 text-sm">Ventas y utilidad por vendedor</h3>
    </div>
    <table class="min-w-full text-sm">
      <thead class="bg-slate-800 text-slate-200 text-left">
        <tr>
          <th class="px-4 py-3">Vendedor</th>
          <th class="px-4 py-3">Total ventas</th>
          <th class="px-4 py-3">Suma precio</th>
          <th class="px-4 py-3">Suma recarga</th>
          <th class="px-4 py-3">Comision</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($porVendedor as $fila): ?>
          <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($fila['asesor']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= $fila['total_ventas'] ?></td>
            <td class="px-4 py-3 text-slate-600">$<?= number_format($fila['suma_precio'], 2) ?></td>
            <td class="px-4 py-3 text-slate-600">$<?= number_format($fila['suma_recarga'], 2) ?></td>
            <td class="px-4 py-3 font-medium text-green-700">$<?= number_format($fila['utilidad'], 2) ?></td>
          </tr>
        <?php endforeach; ?>

        <?php if (empty($porVendedor)): ?>
          <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">No hay ventas que coincidan con estos filtros.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- ===================== Detalle de ventas (ICC) ===================== -->
  <div class="bg-white rounded-2xl shadow overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100">
      <h3 class="font-semibold text-slate-700 text-sm">Detalle: todas las ICC vendidas</h3>
    </div>
    <table class="min-w-full text-sm">
      <thead class="bg-slate-800 text-slate-200 text-left">
        <tr>
          <th class="px-4 py-3">ICC</th>
          <th class="px-4 py-3">DN</th>
          <th class="px-4 py-3">Compañía</th>
          <th class="px-4 py-3">Producto</th>
          <th class="px-4 py-3">Precio</th>
          <th class="px-4 py-3">Comisión</th>
          <th class="px-4 py-3">Asesor</th>
          <th class="px-4 py-3">Fecha venta</th>
          <th class="px-4 py-3">Estatus</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php
          $coloresEstatus = [
            'PENDIENTE' => 'bg-yellow-100 text-yellow-700',
            'EXITOSO'   => 'bg-blue-100 text-blue-700',
            'RECHAZADO' => 'bg-red-100 text-red-700',
          ];
          $etiquetasTipoVenta = ['PUBLICIDAD' => 'PUBLICIDAD', 'ORGANICO' => 'ORGANICO', 'EVENTO' => 'EVENTO'];
        ?>
        <?php foreach ($detalle as $fila): ?>
          <?php $claseEstatus = $coloresEstatus[$fila['estatus']] ?? 'bg-slate-100 text-slate-700'; ?>
          <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($fila['icc']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($fila['dn'] ?? '—') ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($fila['compania']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($fila['producto'] ?? '—') ?></td>
            <td class="px-4 py-3 text-slate-600">$<?= number_format($fila['precio'], 2) ?></td>
            <td class="px-4 py-3 font-medium text-green-700">$<?= number_format($fila['comision'], 2) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($fila['asesor']) ?></td>
            <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars($fila['fecha_registro_venta'] ?? '—') ?></td>
            <td class="px-4 py-3">
              <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold <?= $claseEstatus ?>">
                <?= htmlspecialchars($fila['estatus']) ?>
              </span>
            </td>
          </tr>
        <?php endforeach; ?>

        <?php if (empty($detalle)): ?>
          <tr><td colspan="11" class="px-4 py-6 text-center text-slate-400">No hay ventas que coincidan con estos filtros.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>