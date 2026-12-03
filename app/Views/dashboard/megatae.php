<?php require __DIR__ . '/../layout/header.php'; ?>

<h2 class="text-2xl font-bold text-slate-800 mb-1">Panel de Megatae</h2>
<p class="text-sm text-slate-500 mb-6">Bienvenido, <?= htmlspecialchars($_SESSION['nombre']) ?>.</p>

<div class="bg-white rounded-2xl shadow p-6 max-w-lg">
  <p class="text-slate-700 text-sm">
    La validación de comprobantes de pago ya no se realiza. Las ventas pasan directo a
    <strong>Pendientes</strong>, donde las revisan Captura y Encargado.
  </p>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
