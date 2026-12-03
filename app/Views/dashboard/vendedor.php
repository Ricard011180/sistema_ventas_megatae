<?php require __DIR__ . '/../layout/header.php'; ?>

<h2 class="text-2xl font-bold text-slate-800 mb-1">Panel de Vendedor</h2>
<p class="text-sm text-slate-500 mb-6">Bienvenido, <?= htmlspecialchars($_SESSION['nombre']) ?>. Resumen de hoy <?= date('d/m/Y') ?>.</p>

<!-- ===================== Resumen de hoy (siempre visible) ===================== -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Ventas de hoy</p>
    <p class="text-3xl font-bold text-slate-800 mt-1"><?= $totales['total'] ?></p>
  </div>
  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Pendientes hoy</p>
    <p class="text-3xl font-bold text-yellow-600 mt-1"><?= $totales['pendiente'] ?></p>
  </div>
  <div class="bg-white rounded-2xl shadow p-5">
    <p class="text-xs text-slate-400 uppercase font-semibold">Exitosas / Rechazadas hoy</p>
    <p class="text-3xl font-bold text-slate-800 mt-1">
      <span class="text-blue-600"><?= $totales['exitoso'] ?></span>
      <span class="text-slate-300 mx-1">/</span>
      <span class="text-red-600"><?= $totales['rechazado'] ?></span>
    </p>
  </div>

</div>

<!-- ===================== Buscador de mis ventas ===================== -->
<?php include __DIR__ . '/../venta/_buscador.php'; ?>

<!-- ===================== Ofertas comerciales ===================== -->
<div>
  <h3 class="text-lg font-bold text-slate-800 mb-3">Ofertas comerciales</h3>

  <?php if (empty($ofertas)): ?>
    <div class="bg-white rounded-2xl shadow p-8 text-center text-slate-400 text-sm">
      Por ahora no hay ofertas publicadas.
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
      <?php foreach ($ofertas as $o): ?>
        <div class="bg-white rounded-2xl shadow overflow-hidden">
          <img src="<?= URLROOT ?>/uploads/ofertas/<?= htmlspecialchars($o['imagen']) ?>"
            alt="<?= htmlspecialchars($o['titulo'] ?? 'Oferta') ?>"
            onclick="verOfertaGrande(this.src, '<?= htmlspecialchars(addslashes($o['titulo'] ?? ''), ENT_QUOTES) ?>')"
            class="w-full h-40 object-cover cursor-zoom-in hover:opacity-90 transition">
          <?php if (!empty($o['titulo'])): ?>
            <div class="p-3">
              <p class="font-medium text-slate-800 text-sm truncate"><?= htmlspecialchars($o['titulo']) ?></p>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- ===================== Lightbox: imagen en grande ===================== -->
<div id="lightboxOferta"
  class="hidden fixed inset-0 z-50 items-center justify-center bg-black/80 px-4 py-8"
  onclick="cerrarOfertaGrande()">
  <button type="button" onclick="cerrarOfertaGrande()"
    class="absolute top-5 right-5 text-white text-3xl leading-none hover:text-slate-300">
    &times;
  </button>
  <figure class="max-w-4xl max-h-full">
    <img id="lightboxOfertaImg" src="" alt=""
      class="max-w-full max-h-[85vh] rounded-xl shadow-2xl mx-auto"
      onclick="event.stopPropagation();">
    <figcaption id="lightboxOfertaTitulo" class="text-white text-center text-sm mt-3"></figcaption>
  </figure>
</div>

<script>
  function verOfertaGrande(src, titulo) {
    document.getElementById('lightboxOfertaImg').src = src;
    document.getElementById('lightboxOfertaTitulo').textContent = titulo || '';
    var lightbox = document.getElementById('lightboxOferta');
    lightbox.classList.remove('hidden');
    lightbox.classList.add('flex');
  }

  function cerrarOfertaGrande() {
    var lightbox = document.getElementById('lightboxOferta');
    lightbox.classList.add('hidden');
    lightbox.classList.remove('flex');
    document.getElementById('lightboxOfertaImg').src = '';
  }
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') cerrarOfertaGrande();
  });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>