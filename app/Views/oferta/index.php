<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Ofertas comerciales</h2>
    <p class="text-sm text-slate-500 mt-1">Las imágenes activas se muestran en el panel de los vendedores.</p>
  </div>

  <button type="button" onclick="abrirModalOferta()"
          class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Subir imagen" aria-label="Subir imagen"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg><span>Subir imagen</span></button>
</div>

<?php if (!empty($exito)): ?>
  <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-2">
    <?= htmlspecialchars($exito) ?>
  </div>
<?php endif; ?>

<!-- Galería -->
<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
  <?php foreach ($ofertas as $o): ?>
    <div class="bg-white rounded-2xl shadow overflow-hidden">
      <img src="<?= URLROOT ?>/uploads/ofertas/<?= htmlspecialchars($o['imagen']) ?>"
           alt="<?= htmlspecialchars($o['titulo'] ?? 'Oferta') ?>"
           class="w-full h-40 object-cover <?= !$o['activo'] ? 'opacity-40' : '' ?>">
      <div class="p-4">
        <div class="flex items-center justify-between mb-1">
          <p class="font-medium text-slate-800 truncate"><?= htmlspecialchars($o['titulo'] ?? 'Sin título') ?></p>
          <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold <?= $o['activo'] ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' ?>">
            <?= $o['activo'] ? 'Activa' : 'Inactiva' ?>
          </span>
        </div>
        <p class="text-xs text-slate-400 mb-3">
          Subida por <?= htmlspecialchars($o['creado_por'] ?? '—') ?> · <?= htmlspecialchars($o['fecha_creacion']) ?>
        </p>
        <div class="flex gap-2">
          <form method="POST" action="<?= url('oferta/toggle') ?>">
            <input type="hidden" name="oferta_id" value="<?= $o['oferta_id'] ?>">
            <button type="submit"
                    title="<?= $o['activo'] ? 'Desactivar' : 'Activar' ?>" aria-label="<?= $o['activo'] ? 'Desactivar' : 'Activar' ?>"
                    class="inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-50 transition">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 3v9M6.4 6.4a8 8 0 1011.2 0" stroke-linecap="round"/></svg>
              <span><?= $o['activo'] ? 'Desactivar' : 'Activar' ?></span>
            </button>
          </form>
          <form method="POST" action="<?= url('oferta/eliminar') ?>"
                data-confirmar="¿Eliminar esta imagen? Esta acción no se puede deshacer." >
            <input type="hidden" name="oferta_id" value="<?= $o['oferta_id'] ?>">
            <button type="submit"
                    class="font-medium rounded-lg border border-red-200 text-red-600 hover:bg-red-50 transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Eliminar" aria-label="Eliminar"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Eliminar</span></button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if (empty($ofertas)): ?>
    <div class="col-span-full bg-white rounded-2xl shadow p-8 text-center text-slate-400">
      Aún no has subido ninguna imagen.
    </div>
  <?php endif; ?>
</div>

<!-- ===================== Modal: Subir imagen ===================== -->
<div id="modalOferta"
     class="<?= !empty($abrirModal) ? 'flex' : 'hidden' ?> fixed inset-0 z-50 items-center justify-center bg-black/50 px-4">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative">

    <button type="button" onclick="cerrarModalOferta()"
            class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-xl leading-none">
      &times;
    </button>

    <h3 class="text-xl font-bold text-slate-800 mb-1">Subir imagen</h3>
    <p class="text-sm text-slate-500 mb-4">JPG, PNG, GIF o WEBP. Máximo 5 MB.</p>

    <?php if (!empty($error)): ?>
      <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= url('oferta/index') ?>" enctype="multipart/form-data" class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Título (opcional)</label>
        <input type="text" name="titulo" value="<?= htmlspecialchars($titulo) ?>"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                      focus:outline-none focus:ring-2 focus:ring-indigo-500"
               placeholder="Ej. Promo de fin de mes">
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Imagen</label>
        <input type="file" name="imagen" accept=".jpg,.jpeg,.png,.gif,.webp" required
               class="w-full text-sm text-slate-600
                      file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0
                      file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium
                      hover:file:bg-indigo-100">
      </div>

      <div class="flex justify-end gap-3 pt-2">
        <button type="button" onclick="cerrarModalOferta()"
                class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
          Cancelar
        </button>
        <button type="submit"
                class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
          Subir
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  function abrirModalOferta() {
    var modal = document.getElementById('modalOferta');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }
  function cerrarModalOferta() {
    var modal = document.getElementById('modalOferta');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }
  document.getElementById('modalOferta').addEventListener('click', function (e) {
    if (e.target === this) cerrarModalOferta();
  });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
