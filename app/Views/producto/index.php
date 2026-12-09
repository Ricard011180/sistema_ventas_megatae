<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Productos</h2>
  </div>

  <button type="button" onclick="abrirModalProducto()"
    class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Nuevo producto" aria-label="Nuevo producto"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg><span>Nuevo producto</span></button>
</div>

<?php if (!empty($exito)): ?>
  <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-2">
    <?= htmlspecialchars($exito) ?>
  </div>
<?php endif; ?>

<?php if (!empty($errorGeneral)): ?>
  <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2">
    <?= htmlspecialchars($errorGeneral) ?>
  </div>
<?php endif; ?>

<!-- Buscador (servidor, se conserva al paginar) -->
<form method="GET" action="<?= url('producto/index') ?>" class="flex gap-2 mb-4" data-sin-carga data-busqueda-vivo="resultadosProducto">
  <input type="hidden" name="url" value="producto/index">
  <div class="relative flex-1 max-w-md">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3" stroke-linecap="round"/></svg>
    <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Buscar por producto o tipo" autocomplete="off"
      class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-9 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <a href="<?= url('producto/index') ?>" data-vivo-limpiar
       class="<?= $q === '' ? 'hidden ' : '' ?>absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-lg leading-none px-1"
       title="Limpiar búsqueda" aria-label="Limpiar búsqueda">&times;</a>
  </div>
  <noscript><button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white text-sm font-medium rounded-lg px-4 py-2 transition">Buscar</button></noscript>
</form>

<div id="resultadosProducto">
<!-- Tabla de productos -->
<div class="bg-white rounded-2xl shadow overflow-x-auto">
  <table class="min-w-full text-sm">
    <thead class="bg-slate-800 text-slate-200 text-left">
      <tr>
        <th class="px-4 py-3">ID</th>
        <th class="px-4 py-3">Producto</th>
        <th class="px-4 py-3">Tipo</th>
        <th class="px-4 py-3">Precio</th>
        <th class="px-4 py-3">Recarga</th>
        <th class="px-4 py-3">Comisión</th>
        <?php if ($puedeEditar): ?><th class="px-4 py-3">Acciones</th><?php endif; ?>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($productos as $p): ?>
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-3 text-slate-500"><?= $p['producto_id'] ?></td>
          <td class="px-4 py-3">
            <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-700">
              <?= htmlspecialchars($p['producto']) ?>
            </span>
          </td>
          <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($p['tipo']) ?></td>
          <td class="px-4 py-3 font-medium text-slate-800">$<?= number_format($p['precio'], 2) ?></td>
          <td class="px-4 py-3 text-slate-600">$<?= number_format($p['recarga'], 2) ?></td>
          <td class="px-4 py-3 text-slate-600">$<?= number_format($p['comision'], 2) ?></td>
          <?php if ($puedeEditar): ?>
          <td class="px-4 py-3">
            <div class="flex items-center gap-2">
              <button type="button" title="Editar" aria-label="Editar producto"
                data-id="<?= (int) $p['producto_id'] ?>"
                data-producto="<?= htmlspecialchars($p['producto'], ENT_QUOTES) ?>"
                data-tipo="<?= htmlspecialchars($p['tipo'], ENT_QUOTES) ?>"
                data-precio="<?= htmlspecialchars((string) $p['precio'], ENT_QUOTES) ?>"
                data-recarga="<?= htmlspecialchars((string) $p['recarga'], ENT_QUOTES) ?>"
                data-comision="<?= htmlspecialchars((string) $p['comision'], ENT_QUOTES) ?>"
                onclick="abrirEditarProducto(this)"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-medium px-3 py-1.5 transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M4 20h4l10-10-4-4L4 16v4zM13.5 6.5l4 4" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Editar</span>
              </button>
              <form method="POST" action="<?= url('producto/eliminar') ?>"
                data-confirmar="¿Eliminar el producto <?= htmlspecialchars($p['producto'] . ' $' . number_format($p['precio'], 2), ENT_QUOTES) ?>? Esta acción no se puede deshacer." >
                <input type="hidden" name="producto_id" value="<?= (int) $p['producto_id'] ?>">
                <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
                <input type="hidden" name="pagina" value="<?= (int) $pg['pagina'] ?>">
                <button type="submit" title="Eliminar" aria-label="Eliminar producto"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 text-red-600 hover:bg-red-50 text-xs font-medium px-3 py-1.5 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Eliminar</span>
                </button>
              </form>
            </div>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($productos)): ?>
        <tr>
          <td colspan="7" class="px-4 py-6 text-center text-slate-400">
            <?= $q !== '' ? 'Sin resultados para "' . htmlspecialchars($q) . '".' : 'No hay productos en el catálogo.' ?>
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../layout/_paginacion.php'; ?>
</div>

<!-- ===================== Modal: Nuevo producto ===================== -->
<div id="modalProducto"
  class="<?= !empty($abrirModal) ? 'flex' : 'hidden' ?> fixed inset-0 z-50 items-center justify-center bg-black/50 px-4">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative">

    <button type="button" onclick="cerrarModalProducto()"
      class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-xl leading-none">
      &times;
    </button>

    <h3 class="text-xl font-bold text-slate-800 mb-1">Nuevo producto</h3>
    <p class="text-sm text-slate-500 mb-4"></p>

    <?php if (!empty($error)): ?>
      <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= url('producto/index') ?>" class="space-y-4">
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Producto</label>
          <select name="producto" required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                         focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">Selecciona</option>
            <?php foreach (['PUNTO', 'PREPAGO', 'PORTABILIDAD'] as $opcion): ?>
              <option value="<?= $opcion ?>" <?= ($producto === $opcion) ? 'selected' : '' ?>><?= $opcion ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Tipo</label>
          <select name="tipo" required
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                         focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">Selecciona</option>
            <?php foreach (['ESIM', 'PLANES DE RENTA','FISICA'] as $opcion): ?>
              <option value="<?= $opcion ?>" <?= ($tipo === $opcion) ? 'selected' : '' ?>><?= $opcion ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-3 gap-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Precio</label>
          <input type="number" step="0.01" min="0" name="precio" required value="<?= htmlspecialchars($precio) ?>"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                        focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Recarga</label>
          <input type="number" step="0.01" min="0" name="recarga" required value="<?= htmlspecialchars($recarga) ?>"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                        focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Comisión</label>
          <input type="number" step="0.01" min="0" name="comision" required value="<?= htmlspecialchars($comision) ?>"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                        focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
      </div>

      <div class="flex justify-end gap-3 pt-2">
        <button type="button" onclick="cerrarModalProducto()"
          class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
          Cancelar
        </button>
        <button type="submit"
          class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
          Crear producto
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ===================== Modal: Editar producto ===================== -->
<?php if ($puedeEditar): ?>
<div id="modalEditarProducto" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 px-4">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative">
    <button type="button" onclick="cerrarEditarProducto()" aria-label="Cerrar"
      class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
    <h3 class="text-xl font-bold text-slate-800 mb-4">Editar producto</h3>
    <form method="POST" action="<?= url('producto/editar') ?>" class="space-y-4" id="formEditarProducto" data-vivo-sync>
      <input type="hidden" name="producto_id" id="epId">
      <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
      <input type="hidden" name="pagina" value="<?= (int) $pg['pagina'] ?>">
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Producto</label>
          <select name="producto" id="epProducto" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <?php foreach (['PUNTO', 'PREPAGO', 'PORTABILIDAD'] as $o): ?><option value="<?= $o ?>"><?= $o ?></option><?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Tipo</label>
          <select name="tipo" id="epTipo" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <?php foreach (['ESIM', 'PLANES DE RENTA', 'FISICA'] as $o): ?><option value="<?= $o ?>"><?= $o ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-3 gap-4">
        <div><label class="block text-sm font-medium text-slate-700 mb-1">Precio</label>
          <input type="number" step="0.01" min="0" name="precio" id="epPrecio" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></div>
        <div><label class="block text-sm font-medium text-slate-700 mb-1">Recarga</label>
          <input type="number" step="0.01" min="0" name="recarga" id="epRecarga" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></div>
        <div><label class="block text-sm font-medium text-slate-700 mb-1">Comisión</label>
          <input type="number" step="0.01" min="0" name="comision" id="epComision" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"></div>
      </div>
      <div class="flex justify-end gap-3 pt-2">
        <button type="button" onclick="cerrarEditarProducto()" class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">Cancelar</button>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
  function abrirModalProducto() {
    var modal = document.getElementById('modalProducto');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }

  function cerrarModalProducto() {
    var modal = document.getElementById('modalProducto');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }
  document.getElementById('modalProducto').addEventListener('click', function(e) {
    if (e.target === this) cerrarModalProducto();
  });

  function abrirEditarProducto(btn) {
    document.getElementById('epId').value = btn.dataset.id;
    document.getElementById('epProducto').value = btn.dataset.producto;
    document.getElementById('epTipo').value = btn.dataset.tipo;
    document.getElementById('epPrecio').value = btn.dataset.precio;
    document.getElementById('epRecarga').value = btn.dataset.recarga;
    document.getElementById('epComision').value = btn.dataset.comision;
    var m = document.getElementById('modalEditarProducto');
    m.classList.remove('hidden'); m.classList.add('flex');
  }
  function cerrarEditarProducto() {
    var m = document.getElementById('modalEditarProducto');
    m.classList.add('hidden'); m.classList.remove('flex');
  }
  (function () {
    var m = document.getElementById('modalEditarProducto');
    if (m) m.addEventListener('click', function (e) { if (e.target === this) cerrarEditarProducto(); });
  })();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>