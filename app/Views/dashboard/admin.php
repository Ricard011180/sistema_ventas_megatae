<?php require __DIR__ . '/../layout/header.php'; ?>

<h2 class="text-2xl font-bold text-slate-800 mb-1">Panel de Administración</h2>
<p class="text-sm text-slate-500 mb-6">Bienvenido, <?= htmlspecialchars($_SESSION['nombre']) ?>. Resumen general del sistema.</p>

<!-- Tarjetas de resumen -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Usuarios</p>
    <p class="text-3xl font-bold text-slate-800 mt-1"><?= $totalUsuarios ?></p>
    <a href="<?= url('usuario/index') ?>" class="text-xs text-indigo-600 hover:underline mt-2 inline-block">Ver usuarios →</a>
  </div>

  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Chips eSIM (total)</p>
    <p class="text-3xl font-bold text-slate-800 mt-1"><?= $totalChips ?></p>
    <a href="<?= url('stock/esim') ?>" class="text-xs text-indigo-600 hover:underline mt-2 inline-block">Ver stock →</a>
  </div>

  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Disponibles</p>
    <p class="text-3xl font-bold text-green-600 mt-1"><?= $chipsPorEstatus['DISPONIBLE'] ?></p>
  </div>

  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Pendientes / Exitosos / Rechazados</p>
    <p class="text-3xl font-bold text-slate-800 mt-1">
      <span class="text-yellow-600"><?= $chipsPorEstatus['PENDIENTE'] ?></span>
      <span class="text-slate-300 mx-1">/</span>
      <span class="text-blue-600"><?= $chipsPorEstatus['EXITOSO'] ?></span>
      <span class="text-slate-300 mx-1">/</span>
      <span class="text-red-600"><?= $chipsPorEstatus['RECHAZADO'] ?></span>
    </p>
  </div>
</div>

<!-- Últimos usuarios registrados -->
<div class="bg-white rounded-2xl shadow overflow-hidden">
  <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
    <h3 class="font-semibold text-slate-700 text-sm">Últimos usuarios registrados</h3>
    <a href="<?= url('usuario/index') ?>" class="text-xs text-indigo-600 hover:underline">Ver todos →</a>
  </div>
  <table class="min-w-full text-sm">
    <thead class="bg-slate-50 text-slate-500 text-left">
      <tr>
        <th class="px-4 py-2 font-medium">Nombre</th>
        <th class="px-4 py-2 font-medium">Correo</th>
        <th class="px-4 py-2 font-medium">Rol</th>
        <th class="px-4 py-2 font-medium">Fecha</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($ultimosUsuarios as $u): ?>
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-2 font-medium text-slate-800"><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido']) ?></td>
          <td class="px-4 py-2 text-slate-600"><?= htmlspecialchars($u['correo']) ?></td>
          <td class="px-4 py-2">
            <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-700">
              <?= htmlspecialchars($u['rol']) ?>
            </span>
          </td>
          <td class="px-4 py-2 text-slate-500"><?= htmlspecialchars($u['fecha_creacion']) ?></td>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($ultimosUsuarios)): ?>
        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No hay usuarios registrados.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/_esim_resumen.php'; ?>
<?php include __DIR__ . '/_pospago_resumen.php'; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
