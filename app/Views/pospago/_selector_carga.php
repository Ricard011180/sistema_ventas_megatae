<?php
  // Selector común de "Carga de archivo": elige qué gestión se carga.
  // Requiere $tipoCarga = vinculacion | icc
  $rolCarga = $_SESSION['rol'] ?? '';
  $opcionesCarga = [];
  $opcionesCarga['icc']         = ['icc/index', 'ICC'];
?>
<div class="mb-5">
  <label class="block text-sm font-medium text-slate-700 mb-2">Carga de archivo · ¿Qué deseas gestionar?</label>
  <div class="inline-flex flex-wrap gap-2">
    <?php foreach ($opcionesCarga as $k => $o): $act = ($k === $tipoCarga); ?>
      <a href="<?= url($o[0]) ?>"
         class="px-4 py-2 rounded-lg text-sm font-medium border transition
                <?= $act ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-300 hover:bg-slate-100' ?>">
        <?= htmlspecialchars($o[1]) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>
