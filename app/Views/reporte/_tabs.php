<?php /* Selector de reporte: eSIM / Pospago. Requiere $vistaActual */ ?>
<div class="flex flex-wrap gap-2 mb-5">
  <?php foreach (['reporte-ventas' => ['reporte/ventas', 'Reporte eSIM'], 'reporte-pospago' => ['reporte/pospago', 'Reporte Pospago']] as $k => $t):
      $act = ($vistaActual ?? '') === $k; ?>
    <a href="<?= url($t[0]) ?>" class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $act ? 'bg-slate-800 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' ?>"><?= $t[1] ?></a>
  <?php endforeach; ?>
</div>
