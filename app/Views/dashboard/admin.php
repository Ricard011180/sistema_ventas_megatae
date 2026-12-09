<?php require __DIR__ . '/../layout/header.php'; ?>

<?php
  $mesesEs = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
  $hoyTxt = (int) date('j') . ' de ' . $mesesEs[(int) date('n')] . ' de ' . date('Y');
?>
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2 mb-8">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Panel de Administración</h2>
    <p class="text-sm text-slate-500 mt-1">Bienvenido, <?= htmlspecialchars($_SESSION['nombre']) ?>. Resumen general del sistema.</p>
  </div>
  <p class="text-sm text-slate-400"><?= $hoyTxt ?></p>
</div>


<?php include __DIR__ . '/_esim_resumen.php'; ?>
<?php include __DIR__ . '/_pospago_resumen.php'; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
