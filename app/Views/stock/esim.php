<?php require __DIR__ . '/../layout/header.php'; ?>

<!-- Estilos: en pantallas chicas (< 768px) la tabla se convierte en tarjetas -->
<style>
  @media (max-width: 767px) {
    .tabla-cards,
    .tabla-cards tbody { display: block; width: 100%; }
    .tabla-cards thead { display: none; }

    #tbodyStock tr {
      display: block;
      background: #fff;
      border: 1px solid #e2e8f0;
      border-radius: 1rem;
      box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
      padding: .25rem 1rem;
      margin-bottom: .75rem;
    }
    /* Respeta el filtro del buscador (filas ocultas) */
    #tbodyStock tr.hidden { display: none; }

    #tbodyStock td {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 1rem;
      padding: .6rem 0 !important;
      white-space: normal;
      text-align: right;
      max-width: none;
      border-bottom: 1px solid #f1f5f9;
    }
    #tbodyStock td:last-child { border-bottom: 0; }

    #tbodyStock td[data-label]::before {
      content: attr(data-label);
      flex-shrink: 0;
      text-align: left;
      font-size: .7rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: .03em;
      color: #64748b;
    }

    /* Filas de mensaje ("No hay chips", "Sin resultados") */
    #tbodyStock td:not([data-label]) {
      display: block;
      text-align: center;
    }
  }
</style>

<!-- Encabezado -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4 sm:mb-6">
  <h2 class="text-xl sm:text-2xl font-bold text-slate-800">Stock · SIM</h2>

  <div class="flex flex-col sm:flex-row gap-2">
    <button type="button" onclick="abrirModalIndividual()"
      class="bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Agregar SIM" aria-label="Agregar SIM"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg><span>Agregar SIM</span></button>
  <button type="button" onclick="abrirModalCsv()"
    class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center justify-center px-4 py-2.5 text-sm gap-2" title="Cargar CSV" aria-label="Cargar CSV"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 15V3m0 0l-4 4m4-4l4 4" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Cargar CSV</span></button>
  </div>
</div>

<?php if (!empty($exito)): ?>
  <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-2">
    <?= htmlspecialchars($exito) ?>
  </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
  <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2">
    <?= htmlspecialchars($error) ?>
  </div>
<?php endif; ?>

<!-- ===================== Buscador (servidor; se conserva al paginar) ===================== -->
<form method="GET" action="<?= url('stock/esim') ?>" data-sin-carga
      class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-3 mb-4">
  <input type="hidden" name="url" value="stock/esim">
  <div class="relative w-full sm:flex-1">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2"
         class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
      <circle cx="11" cy="11" r="7"></circle>
      <path d="M21 21l-4.35-4.35" stroke-linecap="round"></path>
    </svg>
    <input type="text" name="q" id="buscadorStockSrv" autocomplete="off" value="<?= htmlspecialchars($q) ?>"
           placeholder="Buscar por ICC o DN"
           class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-9 py-2 text-sm
                  focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <?php if ($q !== ''): ?>
      <a data-cargar href="<?= url('stock/esim') ?>"
         class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-lg leading-none px-1"
         title="Limpiar búsqueda" aria-label="Limpiar búsqueda">&times;</a>
    <?php endif; ?>
  </div>
  <p class="text-sm text-slate-500"><?= (int) $pg['total'] ?> registro<?= $pg['total'] === 1 ? '' : 's' ?></p>
</form>
<script>
  // Busca al dejar de escribir (400 ms)
  (function () {
    var i = document.getElementById('buscadorStockSrv'), t;
    if (!i) return;
    i.addEventListener('input', function () {
      clearTimeout(t);
      t = setTimeout(function () { if (window.cargandoMostrar) window.cargandoMostrar(); i.form.submit(); }, 400);
    });
  })();
</script>

<!-- Tabla en escritorio / tarjetas en móvil -->
<div class="md:bg-white md:rounded-2xl md:shadow md:overflow-x-auto">
  <table class="tabla-cards min-w-full text-sm md:whitespace-nowrap">
    <thead class="bg-slate-800 text-slate-200 text-left">
      <tr>
        <th class="px-4 py-3">ID</th>
        <th class="px-4 py-3">ICC</th>
        <th class="px-4 py-3">DN</th>
        <th class="px-4 py-3">Compañía</th>
        <th class="px-4 py-3">Tipo</th>
        <th class="px-4 py-3">Producto</th>
        <th class="px-4 py-3">Precio</th>
        <th class="px-4 py-3">Comisión</th>
        <th class="px-4 py-3">Fecha de carga</th>
        <th class="px-4 py-3">Asesor</th>
        <th class="px-4 py-3">Estatus</th>
      </tr>
    </thead>
    <tbody id="tbodyStock" class="divide-y divide-slate-100">
      <?php
        $colores = [
          'DISPONIBLE' => 'bg-green-100 text-green-700',
          'POR_VALIDAR' => 'bg-orange-100 text-orange-700',
          'PENDIENTE'  => 'bg-yellow-100 text-yellow-700',
          'EXITOSO'    => 'bg-blue-100 text-blue-700',
          'RECHAZADO'  => 'bg-red-100 text-red-700',
        ];
      ?>
      <?php foreach ($chips as $c): ?>
        <?php
          $claseEstatus = $colores[$c['estatus']] ?? 'bg-slate-100 text-slate-700';

          $esFisica  = ($c['tipo_sim'] ?? 'ESIM') === 'FISICA';
          $claseTipo = $esFisica ? 'bg-orange-100 text-orange-700' : 'bg-purple-100 text-purple-700';
          $textoTipo = $esFisica ? 'FISICA' : 'ESIM';

          // Texto sobre el que busca el filtro
          $textoBusqueda = implode(' ', [
            $c['icc'] ?? '',
            $c['dn'] ?? '',
          ]);
        ?>
        <tr class="fila-chip hover:bg-slate-50" data-buscar="<?= htmlspecialchars($textoBusqueda, ENT_QUOTES) ?>">
          <td data-label="ID" class="px-4 py-3 text-slate-500"><?= $c['id'] ?></td>
          <td data-label="ICC" class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($c['icc']) ?></td>
          <td data-label="DN" class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['dn'] ?? '—') ?></td>
          <td data-label="Compañía" class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['compania']) ?></td>
          <td data-label="Tipo" class="px-4 py-3">
            <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold <?= $claseTipo ?>">
              <?= $textoTipo ?>
            </span>
          </td>
          <td data-label="Producto" class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['producto'] ?? '—') ?></td>
          <td data-label="Precio" class="px-4 py-3 text-slate-600"><?= $c['precio'] !== null ? '$' . number_format($c['precio'], 2) : '—' ?></td>
          <td data-label="Comisión" class="px-4 py-3 text-slate-600"><?= $c['comision'] !== null ? '$' . number_format($c['comision'], 2) : '—' ?></td>
          <td data-label="Fecha de carga" class="px-4 py-3 text-slate-500"><?= htmlspecialchars($c['fecha_carga_stock']) ?></td>
          <td data-label="Asesor" class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['asesor'] ?? '—') ?></td>
          <td data-label="Estatus" class="px-4 py-3">
            <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold <?= $claseEstatus ?>">
              <?= htmlspecialchars(str_replace('_', ' ', $c['estatus'])) ?>
            </span>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($chips)): ?>
        <tr>
          <td colspan="11" class="px-4 py-6 text-center text-slate-400"><?= $q !== "" ? "Sin resultados para \"" . htmlspecialchars($q) . "\"." : "No hay chips en stock." ?></td>
        </tr>
      <?php endif; ?>

      <!-- Fila que se muestra cuando la búsqueda no encuentra nada -->
      <tr id="filaSinResultados" class="hidden">
        <td colspan="11" class="px-4 py-6 text-center text-slate-400">
          Sin resultados para "<span id="textoSinResultados"></span>".
        </td>
      </tr>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../layout/_paginacion.php'; ?>

<!-- ===================== Modal: Cargar CSV ===================== -->
<div id="modalCsv"
  class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 p-4 overflow-y-auto">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-4 sm:p-6 relative max-h-[90vh] overflow-y-auto">

    <button type="button" onclick="cerrarModalCsv()"
      class="absolute top-3 right-3 sm:top-4 sm:right-4 text-slate-400 hover:text-slate-600 text-xl leading-none">
      &times;
    </button>

    <h3 class="text-lg sm:text-xl font-bold text-slate-800 mb-1 pr-6">Cargar stock de SIM</h3>
    <p class="text-sm text-slate-500 mb-4">
      El archivo <strong>.csv</strong> debe traer, en este orden:
      <code class="block mt-1 bg-slate-100 rounded px-2 py-1 text-xs break-all">icc,dn,compania,producto,precio,comision,tipo_sim,asesor</code>
    </p>

    <form method="POST" action="<?= url('stock/esim') ?>" enctype="multipart/form-data" class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Archivo CSV</label>
        <input type="file" name="csv_file" accept=".csv" required
          class="w-full text-sm text-slate-600
                 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0
                 file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium
                 hover:file:bg-indigo-100">
      </div>

      <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3 pt-2">
        <button type="button" onclick="cerrarModalCsv()"
          class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
          Cancelar
        </button>
        <button type="submit"
          class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
          Cargar
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ===================== Modal: Agregar SIM individual ===================== -->
<div id="modalIndividual"
  class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 p-4 overflow-y-auto">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-4 sm:p-6 relative max-h-[90vh] overflow-y-auto">
    <button type="button" onclick="cerrarModalIndividual()" aria-label="Cerrar"
      class="absolute top-3 right-3 sm:top-4 sm:right-4 text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
    <h3 class="text-lg sm:text-xl font-bold text-slate-800 mb-1 pr-6">Agregar SIM al stock</h3>
    <p class="text-sm text-slate-500 mb-4">Alta de una sola SIM. Para muchas a la vez usa <strong>Cargar CSV</strong>.</p>

    <?php if (!empty($errorInd)): ?>
      <div class="mb-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-3 py-2"><?= htmlspecialchars($errorInd) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= url('stock/esim') ?>" class="space-y-4">
      <input type="hidden" name="accion" value="individual">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">ICC <span class="text-red-500">*</span></label>
        <input type="text" name="icc" required maxlength="20" pattern="\d{19}F" autocomplete="off"
          value="<?= htmlspecialchars($ind['icc']) ?>" placeholder="19 dígitos + F"
          title="19 dígitos y una F mayúscula al final"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500">
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">DN <span class="text-slate-400 font-normal">(opcional)</span></label>
          <input type="text" name="dn" inputmode="numeric" maxlength="15" pattern="\d{7,15}" autocomplete="off"
            value="<?= htmlspecialchars($ind['dn']) ?>"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Compañía <span class="text-red-500">*</span></label>
          <input type="text" name="compania" required list="listaCompanias" autocomplete="off"
            value="<?= htmlspecialchars($ind['compania']) ?>"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <datalist id="listaCompanias">
            <?php foreach ($companias as $co): ?><option value="<?= htmlspecialchars($co) ?>"><?php endforeach; ?>
          </datalist>
        </div>
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Producto del catálogo <span class="text-red-500">*</span></label>
        <select name="producto_id" required
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <option value="">Selecciona…</option>
          <?php foreach ($catalogo as $p): ?>
            <option value="<?= (int) $p['producto_id'] ?>" <?= (int) $ind['producto_id'] === (int) $p['producto_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($p['tipo'] . ' · ' . $p['producto'] . ' · $' . number_format($p['precio'], 2) . ' · comisión $' . number_format($p['comision'], 2)) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <p class="text-xs text-slate-400 mt-1">El tipo de SIM, precio, recarga y comisión salen del catálogo.</p>
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Asesor <span class="text-slate-400 font-normal">(opcional)</span></label>
        <select name="asesor"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <option value="">Bolsa general (sin asignar)</option>
          <?php foreach ($vendedores as $v): $n = $v['nombre'] . ' ' . $v['apellido']; ?>
            <option value="<?= htmlspecialchars($n) ?>" <?= $ind['asesor'] === $n ? 'selected' : '' ?>><?= htmlspecialchars($n) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3 pt-2">
        <button type="button" onclick="cerrarModalIndividual()" class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">Cancelar</button>
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">Guardar SIM</button>
      </div>
    </form>
  </div>
</div>
<script>
  function abrirModalIndividual() {
    var m = document.getElementById('modalIndividual');
    m.classList.remove('hidden'); m.classList.add('flex');
  }
  function cerrarModalIndividual() {
    var m = document.getElementById('modalIndividual');
    m.classList.add('hidden'); m.classList.remove('flex');
  }
  document.getElementById('modalIndividual').addEventListener('click', function (e) {
    if (e.target === this) cerrarModalIndividual();
  });
  <?php if (!empty($errorInd)): ?>abrirModalIndividual();<?php endif; ?>
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>