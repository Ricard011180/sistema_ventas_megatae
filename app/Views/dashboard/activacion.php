<?php require __DIR__ . '/../layout/header.php'; ?>

<h2 class="text-2xl font-bold text-slate-800 mb-1">Panel de Activación</h2>
<p class="text-sm text-slate-500 mb-6">Bienvenido, <?= htmlspecialchars($_SESSION['nombre']) ?>. Stock disponible general.</p>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Total disponible</p>
    <p class="text-3xl font-bold text-green-600 mt-1"><?= $totalDisponible ?></p>
  </div>
  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Combinaciones distintas</p>
    <p class="text-3xl font-bold text-slate-800 mt-1"><?= count($stock) ?></p>
  </div>
</div>

<div class="bg-white rounded-2xl shadow overflow-hidden">
  <table class="min-w-full text-sm">
    <thead class="bg-slate-800 text-slate-200 text-left">
      <tr>
        <th class="px-4 py-3">Compañía</th>
        <th class="px-4 py-3">Producto</th>
        <th class="px-4 py-3">Precio</th>
        <th class="px-4 py-3">Cantidad disponible</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($stock as $fila): ?>
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($fila['compania']) ?></td>
          <td class="px-4 py-3">
            <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-700">
              <?= htmlspecialchars($fila['producto'] ?? '—') ?>
            </span>
          </td>
          <td class="px-4 py-3 text-slate-600">$<?= number_format($fila['precio'], 2) ?></td>
          <td class="px-4 py-3 font-semibold text-green-700"><?= $fila['cantidad'] ?></td>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($stock)): ?>
        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No hay stock disponible en este momento.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
