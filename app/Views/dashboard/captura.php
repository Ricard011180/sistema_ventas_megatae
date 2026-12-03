<?php require __DIR__ . '/../layout/header.php'; ?>

<h2 class="text-2xl font-bold text-slate-800 mb-1">Panel de Captura</h2>
<p class="text-sm text-slate-500 mb-6">Bienvenido, <?= htmlspecialchars($_SESSION['nombre']) ?>.</p>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Captura de datos</p>
    <p class="text-slate-600 text-sm mt-2">Aquí puedes colocar el formulario de captura de información.</p>
  </div>
  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Registros capturados hoy</p>
    <p class="text-slate-600 text-sm mt-2">Espacio reservado para el conteo de registros del día.</p>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
