<?php
/**
 * Paginación reutilizable (10 en 10).
 * Espera $pg = ['pagina'=>int, 'paginas'=>int, 'total'=>int, 'por'=>int, 'base'=>string]
 * 'base' es una URL que ya trae "?" (ej. url('usuario/index') . '&q=ana').
 */
$pgPagina  = (int) ($pg['pagina'] ?? 1);
$pgPaginas = (int) ($pg['paginas'] ?? 1);
$pgTotal   = (int) ($pg['total'] ?? 0);
$pgPor     = (int) ($pg['por'] ?? 10);
$pgBase    = (string) ($pg['base'] ?? '');
if ($pgTotal > 0):
    $pgDesde = ($pgPagina - 1) * $pgPor + 1;
    $pgHasta = min($pgPagina * $pgPor, $pgTotal);
    $pgIni = max(1, $pgPagina - 2);
    $pgFin = min($pgPaginas, $pgPagina + 2);
    $pgLink = 'px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-sm';
?>
<nav class="flex flex-col sm:flex-row items-center justify-between gap-3 mt-4 text-sm" aria-label="Paginación">
  <span class="text-slate-500">Mostrando <?= $pgDesde ?>–<?= $pgHasta ?> de <?= $pgTotal ?></span>
  <?php if ($pgPaginas > 1): ?>
  <div class="flex flex-wrap items-center gap-1.5 justify-center">
    <?php if ($pgPagina > 1): ?>
      <a data-cargar href="<?= htmlspecialchars($pgBase) ?>&pagina=<?= $pgPagina - 1 ?>" class="<?= $pgLink ?>" title="Página anterior" aria-label="Página anterior">←</a>
    <?php endif; ?>
    <?php if ($pgIni > 1): ?>
      <a data-cargar href="<?= htmlspecialchars($pgBase) ?>&pagina=1" class="<?= $pgLink ?>">1</a>
      <?php if ($pgIni > 2): ?><span class="px-1 text-slate-400">…</span><?php endif; ?>
    <?php endif; ?>
    <?php for ($i = $pgIni; $i <= $pgFin; $i++): ?>
      <?php if ($i === $pgPagina): ?>
        <span class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-medium" aria-current="page"><?= $i ?></span>
      <?php else: ?>
        <a data-cargar href="<?= htmlspecialchars($pgBase) ?>&pagina=<?= $i ?>" class="<?= $pgLink ?>"><?= $i ?></a>
      <?php endif; ?>
    <?php endfor; ?>
    <?php if ($pgFin < $pgPaginas): ?>
      <?php if ($pgFin < $pgPaginas - 1): ?><span class="px-1 text-slate-400">…</span><?php endif; ?>
      <a data-cargar href="<?= htmlspecialchars($pgBase) ?>&pagina=<?= $pgPaginas ?>" class="<?= $pgLink ?>"><?= $pgPaginas ?></a>
    <?php endif; ?>
    <?php if ($pgPagina < $pgPaginas): ?>
      <a data-cargar href="<?= htmlspecialchars($pgBase) ?>&pagina=<?= $pgPagina + 1 ?>" class="<?= $pgLink ?>" title="Página siguiente" aria-label="Página siguiente">→</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</nav>
<?php endif; ?>
