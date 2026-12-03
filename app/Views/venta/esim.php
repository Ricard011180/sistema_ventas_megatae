<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Ventas · SIM</h2>
    <p class="text-sm text-slate-500 mt-1">
      Ventas de <?= htmlspecialchars($_SESSION['nombre']) ?>.
    </p>
  </div>

  <button type="button" onclick="abrirModalVenta()"
          class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Sacar venta" aria-label="Sacar venta"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg><span>Sacar venta</span></button>
</div>

<?php if (!empty($exito)): ?>
  <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-2">
    <?= htmlspecialchars($exito) ?>
  </div>
<?php endif; ?>

<?php if (!empty($error) && empty($abrirModal)): ?>
  <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2">
    <?= htmlspecialchars($error) ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/_buscador.php'; ?>

<!-- Pestañas -->
<div class="flex gap-2 mb-4">
  <?php
    $tabs = ['pendiente' => 'Pendientes', 'exitoso' => 'Exitosos', 'rechazado' => 'Rechazados'];
    foreach ($tabs as $clave => $etiqueta):
      $activa = $tab === $clave;
  ?>
    <a href="<?= url('venta/esim') ?>&tab=<?= $clave ?>"
       class="px-4 py-2 rounded-lg text-sm font-medium transition
              <?= $activa ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' ?>">
      <?= $etiqueta ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Tabla -->
<div class="bg-white rounded-2xl shadow overflow-x-auto">
  <table class="min-w-full text-sm">
    <thead class="bg-slate-800 text-slate-200 text-left">
      <tr>
        <th class="px-4 py-3">ID</th>
        <th class="px-4 py-3">ICC</th>
        <th class="px-4 py-3">DN</th>
        <th class="px-4 py-3">Compañía</th>
        <th class="px-4 py-3">Tipo</th>
        <th class="px-4 py-3">Producto</th>
        <th class="px-4 py-3">Precio</th>
        <th class="px-4 py-3">Tipo venta</th>
        <th class="px-4 py-3">Asesor</th>
        <th class="px-4 py-3">Fecha venta</th>
        <th class="px-4 py-3">Estatus</th>
        <?php if ($tab === 'rechazado'): ?>
          <th class="px-4 py-3">Motivo</th>
        <?php endif; ?>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php
        $colores = [
          'POR_VALIDAR' => 'bg-orange-100 text-orange-700',
          'PENDIENTE'  => 'bg-yellow-100 text-yellow-700',
          'EXITOSO'    => 'bg-blue-100 text-blue-700',
          'RECHAZADO'  => 'bg-red-100 text-red-700',
        ];
        $etiquetasTipoVenta = ['PUBLICIDAD' => 'PUBLICIDAD', 'ORGANICO' => 'ORGANICO', 'EVENTO' => 'EVENTO'];
      ?>
      <?php foreach ($chips as $c): ?>
        <?php
          $claseEstatus = $colores[$c['estatus']] ?? 'bg-slate-100 text-slate-700';
          $esFisica  = ($c['tipo_sim'] ?? 'ESIM') === 'FISICA';
          $claseTipo = $esFisica ? 'bg-orange-100 text-orange-700' : 'bg-purple-100 text-purple-700';
        ?>
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-3 text-slate-500"><?= $c['id'] ?></td>
          <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($c['icc']) ?></td>
          <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['dn'] ?? '—') ?></td>
          <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['compania']) ?></td>
          <td class="px-4 py-3">
            <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold <?= $claseTipo ?>">
              <?= $esFisica ? 'Física' : 'eSIM' ?>
            </span>
          </td>
          <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['producto'] ?? '—') ?></td>
          <td class="px-4 py-3 text-slate-600"><?= $c['precio'] !== null ? '$' . number_format($c['precio'], 2) : '—' ?></td>
          <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($etiquetasTipoVenta[$c['tipo_venta']] ?? '—') ?></td>
          <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['asesor'] ?? '—') ?></td>
          <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars($c['fecha_registro_venta'] ?? '—') ?></td>
          <td class="px-4 py-3">
            <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold <?= $claseEstatus ?>">
              <?= htmlspecialchars(str_replace('_', ' ', $c['estatus'])) ?>
            </span>
          </td>
          <?php if ($tab === 'rechazado'): ?>
            <td class="px-4 py-3 text-slate-600 max-w-xs"><?= htmlspecialchars($c['comentario_rechazo'] ?? '—') ?></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>

      <?php if (empty($chips)): ?>
        <tr><td colspan="<?= $tab === 'rechazado' ? 13 : 12 ?>" class="px-4 py-6 text-center text-slate-400">No hay chips en esta pestaña.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- ===================== Paginación (10 en 10) ===================== -->
  <?php if ($totalRegistros > 0): ?>
    <?php
      $inicioRango = (($pagina - 1) * $porPagina) + 1;
      $finRango = min($pagina * $porPagina, $totalRegistros);
    ?>
    <div class="flex items-center justify-between px-4 py-3 border-t border-slate-100 text-sm text-slate-500">
      <p>
        Mostrando <span class="font-medium text-slate-700"><?= $inicioRango ?>–<?= $finRango ?></span>
        de <span class="font-medium text-slate-700"><?= $totalRegistros ?></span>
      </p>

      <div class="flex items-center gap-1">
        <?php if ($pagina > 1): ?>
          <a href="<?= url('venta/esim') ?>&tab=<?= $tab ?>&pagina=<?= $pagina - 1 ?>"
             class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 transition">‹ Anterior</a>
        <?php else: ?>
          <span class="px-3 py-1.5 rounded-lg border border-slate-100 text-slate-300 cursor-not-allowed">‹ Anterior</span>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPaginas; $p++): ?>
          <?php if ($p === $pagina): ?>
            <span class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-medium"><?= $p ?></span>
          <?php else: ?>
            <a href="<?= url('venta/esim') ?>&tab=<?= $tab ?>&pagina=<?= $p ?>"
               class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 transition"><?= $p ?></a>
          <?php endif; ?>
        <?php endfor; ?>

        <?php if ($pagina < $totalPaginas): ?>
          <a href="<?= url('venta/esim') ?>&tab=<?= $tab ?>&pagina=<?= $pagina + 1 ?>"
             class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 transition">Siguiente ›</a>
        <?php else: ?>
          <span class="px-3 py-1.5 rounded-lg border border-slate-100 text-slate-300 cursor-not-allowed">Siguiente ›</span>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- ===================== Modal: Sacar venta ===================== -->
<div id="modalVenta"
     class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 px-4">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative max-h-[92vh] overflow-y-auto">

    <button type="button" onclick="cerrarModalVenta()"
            class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-xl leading-none">
      &times;
    </button>

    <h3 class="text-xl font-bold text-slate-800 mb-1">Sacar venta</h3>

    <?php if (!empty($error) && !empty($abrirModal)): ?>
      <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <?php if (empty($disponibles)): ?>
      <p class="text-sm text-slate-500 bg-slate-50 rounded-lg px-4 py-3">
        No hay chips disponibles para vender en este momento.
      </p>
    <?php else: ?>
      <form method="POST" action="<?= url('venta/esim') ?>&tab=pendiente" enctype="multipart/form-data"
            onsubmit="return enviarVenta(this);"
            class="space-y-4" id="formVenta">

        <!-- Indicador de pasos -->
        <p id="indicadorPaso" class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
          Paso 1 de 2 · Datos de la venta
        </p>

        <div id="paso1" class="space-y-4">

        <div class="relative">
          <label class="block text-sm font-medium text-slate-700 mb-1">ICC</label>
          <input type="text" id="buscarIcc" autocomplete="off"
                 placeholder="Escribe los últimos dígitos del ICC..."
                 oninput="filtrarIcc()" onfocus="filtrarIcc()"
                 class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                        focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <input type="hidden" name="chip_id" id="campoChipId" value="">

          <div id="listaIcc"
               class="hidden absolute z-10 mt-1 w-full bg-white border border-slate-200
                      rounded-lg shadow-lg max-h-48 overflow-y-auto"></div>
        </div>

        <!-- Datos de referencia (no se editan) -->
        <div class="grid grid-cols-3 gap-3">
          <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Tipo</label>
            <input type="text" id="campoTipo" readonly value="—"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Compañía</label>
            <input type="text" id="campoCompania" readonly value="—"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Producto</label>
            <input type="text" id="campoProducto" readonly value="—"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
          </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
          <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Precio</label>
            <input type="text" id="campoPrecio" readonly value="—"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Recarga</label>
            <input type="text" id="campoRecarga" readonly value="—"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
          </div>
          <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Comisión</label>
            <input type="text" id="campoComision" readonly value="—"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
          </div>
        </div>

        <!-- DN: si el chip ya trae número, se muestra bloqueado; si no, se captura -->
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">DN</label>
          <input type="text" name="dn" id="campoDn" required
                 class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                        focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="Número asignado (DN)">
          <p id="notaDn" class="hidden text-xs text-green-600 mt-1">Este chip ya tiene número asignado.</p>
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Tipo de venta</label>
          <select name="tipo_venta" required onchange="avanzarPaso2()"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                         focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <option value="">Selecciona</option>
            <option value="PUBLICIDAD">PUBLICIDAD</option>
            <option value="ORGANICO">ORGANICO</option>
            <option value="EVENTO">EVENTO</option>
          </select>
        </div>

        <div class="flex justify-end gap-3 pt-2">
          <button type="button" onclick="cerrarModalVenta()"
                  class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
            Cancelar
          </button>
          <button type="button" onclick="avanzarPaso2()"
                  class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
            Siguiente →
          </button>
        </div>
        </div><!-- /paso1 -->

        <!-- ===== Paso 2: pago ===== -->
        <div id="paso2" class="hidden space-y-4">

          <p id="resumenPaso1" class="text-xs text-slate-500 bg-slate-50 rounded-lg px-3 py-2"></p>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Método de pago</label>
            <div class="flex gap-5 text-sm">
              <label class="inline-flex items-center gap-2">
                <input type="radio" name="pago_metodo" value="TRANSFERENCIA" onchange="filtrarCuentas()"> Transferencia
              </label>
              <label class="inline-flex items-center gap-2">
                <input type="radio" name="pago_metodo" value="DEPOSITO" onchange="filtrarCuentas()"> Depósito
              </label>
              <label class="inline-flex items-center gap-2">
                <input type="radio" name="pago_metodo" value="EFECTIVO" onchange="filtrarCuentas()"> Efectivo
              </label>
            </div>
          </div>

          <div id="bloqueCuenta">
            <label class="block text-sm font-medium text-slate-700 mb-1">Cuenta a la que se envió</label>
            <select name="pago_cuenta_id" id="selectCuenta"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                           focus:outline-none focus:ring-2 focus:ring-indigo-500">
              <option value="">Primero elige el método de pago</option>
              <?php foreach (($cuentas ?? []) as $cu): ?>
                <option value="<?= (int) $cu['cuenta_id'] ?>" data-metodo="<?= htmlspecialchars($cu['metodo']) ?>" hidden disabled>
                  <?= htmlspecialchars(CuentaPago::etiqueta($cu)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Número de referencia <span id="refOpcional" class="hidden text-xs text-slate-400 font-normal">(opcional en efectivo)</span></label>
            <input type="text" name="pago_referencia" maxlength="40" autocomplete="off"
                   placeholder="Referencia / folio del pago"
                   oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9\-]/g,'')"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase
                          focus:outline-none focus:ring-2 focus:ring-indigo-500">
          </div>

          <div id="bloqueComprobante">
            <label class="block text-sm font-medium text-slate-700 mb-1">Comprobante (imagen)</label>
            <input type="file" name="comprobante" id="campoComprobante" accept="image/jpeg,image/png,image/webp"
                   onchange="previsualizarComprobante(this)"
                   class="w-full text-sm text-slate-600
                          file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0
                          file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium
                          hover:file:bg-indigo-100">
            <p class="text-xs text-slate-400 mt-1">JPG, PNG o WEBP, máximo 5 MB.</p>
            <img id="vistaPreviaComprobante" alt="" class="hidden mt-2 max-h-40 rounded-lg border border-slate-200">
          </div>

          <div class="flex justify-end gap-3 pt-2">
            <button type="button" onclick="volverPaso1()"
                    class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
              ← Atrás
            </button>
            <button type="submit" id="btnGuardarVenta"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
              Guardar venta
            </button>
          </div>
        </div><!-- /paso2 -->
      </form>
    <?php endif; ?>
  </div>
</div>

<script>
  // Chips que este vendedor puede tomar (asignados a él + bolsa general).
  var chipsDisponibles = [
    <?php foreach ($disponibles as $d): ?>
    {
      id: "<?= $d['id'] ?>",
      icc: "<?= htmlspecialchars(addslashes($d['icc']), ENT_QUOTES) ?>",
      dn: "<?= htmlspecialchars(addslashes($d['dn'] ?? ''), ENT_QUOTES) ?>",
      tipo: "<?= ($d['tipo_sim'] ?? 'ESIM') === 'FISICA' ? 'Física' : 'eSIM' ?>",
      compania: "<?= htmlspecialchars(addslashes($d['compania']), ENT_QUOTES) ?>",
      producto: "<?= htmlspecialchars(addslashes($d['producto'] ?? '—'), ENT_QUOTES) ?>",
      precio: "<?= $d['precio'] !== null ? number_format($d['precio'], 2) : '' ?>",
      recarga: "<?= $d['recarga'] !== null ? number_format($d['recarga'], 2) : '' ?>",
      comision: "<?= $d['comision'] !== null ? number_format($d['comision'], 2) : '' ?>"
    },
    <?php endforeach; ?>
  ];

  // ===== Formulario en 2 pasos: 1) datos de la venta  2) pago =====
  function mostrarPaso(n) {
    document.getElementById('paso1').classList.toggle('hidden', n !== 1);
    document.getElementById('paso2').classList.toggle('hidden', n !== 2);
    document.getElementById('indicadorPaso').textContent =
      n === 1 ? 'Paso 1 de 2 · Datos de la venta' : 'Paso 2 de 2 · Pago';
  }

  // Se llama al elegir el tipo de venta (o con "Siguiente")
  function avanzarPaso2() {
    var form = document.getElementById('formVenta');
    var tipo = form.tipo_venta.value;
    if (!tipo) return;   // se quedó en "Selecciona"

    if (document.getElementById('campoChipId').value === '') {
      alert('Primero busca y selecciona un ICC de la lista de resultados.');
      form.tipo_venta.value = '';
      return;
    }
    if (form.dn.value.trim() === '') {
      alert('Captura el DN antes de continuar.');
      form.tipo_venta.value = '';
      return;
    }

    document.getElementById('resumenPaso1').textContent =
      'ICC ' + document.getElementById('buscarIcc').value + ' · DN ' + form.dn.value.trim() + ' · ' + tipo;
    mostrarPaso(2);
  }

  function volverPaso1() { mostrarPaso(1); }

  // Muestra solo las cuentas del método elegido (transferencia / depósito)
  function filtrarCuentas() {
    var metodo = (document.querySelector('input[name="pago_metodo"]:checked') || {}).value;
    var sel = document.getElementById('selectCuenta');
    var hay = false;
    var esEfectivo = metodo === 'EFECTIVO';
    // En efectivo no hay cuenta destino y la referencia es opcional
    document.getElementById('bloqueCuenta').classList.toggle('hidden', esEfectivo);
    document.getElementById('refOpcional').classList.toggle('hidden', !esEfectivo);
    document.getElementById('bloqueComprobante').classList.toggle('hidden', esEfectivo);
    if (esEfectivo) {
      var cc = document.getElementById('campoComprobante');
      cc.value = '';
      document.getElementById('vistaPreviaComprobante').classList.add('hidden');
    }
    sel.value = '';
    Array.prototype.forEach.call(sel.options, function (op) {
      if (!op.dataset.metodo) return;
      var visible = op.dataset.metodo === metodo;
      op.hidden = !visible;
      op.disabled = !visible;
      if (visible) hay = true;
    });
    sel.options[0].textContent = !metodo ? 'Primero elige el método de pago'
      : (hay ? 'Selecciona la cuenta' : 'No hay cuentas configuradas para este método');
  }

  function previsualizarComprobante(input) {
    var img = document.getElementById('vistaPreviaComprobante');
    var f = input.files[0];
    img.classList.add('hidden');
    if (!f) return;
    if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) {
      alert('El comprobante debe ser una imagen JPG, PNG o WEBP.'); input.value = ''; return;
    }
    if (f.size > 5 * 1024 * 1024) {
      alert('El comprobante pesa más de 5 MB.'); input.value = ''; return;
    }
    img.src = URL.createObjectURL(f);
    img.classList.remove('hidden');
  }

  // Envío del formulario. En el paso 1 (p. ej. con Enter) solo avanza.
  function enviarVenta(form) {
    if (document.getElementById('paso2').classList.contains('hidden')) {
      if (!form.tipo_venta.value) { alert('Elige el tipo de venta para continuar.'); return false; }
      avanzarPaso2();
      return false;
    }
    if (!form.querySelector('input[name="pago_metodo"]:checked')) {
      alert('Selecciona el método de pago: transferencia, depósito o efectivo.'); return false;
    }
    var metodoSel = form.querySelector('input[name="pago_metodo"]:checked').value;
    if (metodoSel !== 'EFECTIVO' && !form.pago_cuenta_id.value) {
      alert('Selecciona la cuenta a la que se envió el pago.'); return false;
    }
    var refVal = form.pago_referencia.value.trim();
    if ((metodoSel !== 'EFECTIVO' || refVal !== '') && !/^[A-Z0-9\-]{4,40}$/.test(refVal)) {
      alert('Captura el número de referencia (4 a 40 caracteres).'); return false;
    }
    if (metodoSel !== 'EFECTIVO' && !form.comprobante.files.length) {
      alert('Sube la imagen del comprobante.'); return false;
    }
    return true;   // app.js bloquea el botón para evitar doble envío
  }

  function abrirModalVenta() {
    var modal = document.getElementById('modalVenta');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }
  function cerrarModalVenta() {
    var modal = document.getElementById('modalVenta');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }
  document.getElementById('modalVenta').addEventListener('click', function (e) {
    if (e.target === this) cerrarModalVenta();
  });

  // Filtra por CUALQUIER parte del texto escrito (incluye los últimos dígitos).
  function filtrarIcc() {
    var texto = document.getElementById('buscarIcc').value.trim();
    var lista = document.getElementById('listaIcc');

    // Si el texto cambia, se invalida la selección anterior
    document.getElementById('campoChipId').value = '';
    limpiarInfo();

    if (texto === '') {
      lista.classList.add('hidden');
      lista.innerHTML = '';
      return;
    }

    var coincidencias = chipsDisponibles.filter(function (c) {
      return c.icc.indexOf(texto) !== -1;
    }).slice(0, 20);

    lista.innerHTML = '';

    if (coincidencias.length === 0) {
      lista.innerHTML = '<div class="px-3 py-2 text-sm text-slate-400">Sin coincidencias</div>';
      lista.classList.remove('hidden');
      return;
    }

    coincidencias.forEach(function (c) {
      var item = document.createElement('div');
      item.className = 'px-3 py-2 text-sm hover:bg-indigo-50 cursor-pointer flex justify-between gap-2';
      item.innerHTML = '<span class="font-medium text-slate-800">' + c.icc + '</span>' +
                        '<span class="text-slate-400">' + c.tipo + ' · ' + c.compania + '</span>';
      item.addEventListener('click', function () { seleccionarIcc(c); });
      lista.appendChild(item);
    });

    lista.classList.remove('hidden');
  }

  function seleccionarIcc(c) {
    document.getElementById('buscarIcc').value = c.icc;
    document.getElementById('campoChipId').value = c.id;
    document.getElementById('campoTipo').value     = c.tipo || '—';
    document.getElementById('campoCompania').value = c.compania || '—';
    document.getElementById('campoProducto').value = c.producto || '—';
    document.getElementById('campoPrecio').value    = c.precio   ? '$' + c.precio   : '—';
    document.getElementById('campoRecarga').value   = c.recarga  ? '$' + c.recarga  : '—';
    document.getElementById('campoComision').value  = c.comision ? '$' + c.comision : '—';

    // DN: si el chip ya trae número se muestra bloqueado y no es obligatorio;
    // si viene vacío (NULL), el vendedor debe capturarlo.
    configurarDn(c.dn);

    var lista = document.getElementById('listaIcc');
    lista.classList.add('hidden');
    lista.innerHTML = '';
  }

  function configurarDn(dn) {
    var campo = document.getElementById('campoDn');
    var nota  = document.getElementById('notaDn');

    if (dn) {
      campo.value = dn;
      campo.readOnly = true;
      campo.required = false;
      campo.classList.add('bg-slate-50', 'text-slate-600');
      nota.classList.remove('hidden');
    } else {
      campo.value = '';
      campo.readOnly = false;
      campo.required = true;
      campo.classList.remove('bg-slate-50', 'text-slate-600');
      nota.classList.add('hidden');
    }
  }

  function limpiarInfo() {
    document.getElementById('campoTipo').value = '—';
    document.getElementById('campoCompania').value = '—';
    document.getElementById('campoProducto').value = '—';
    document.getElementById('campoPrecio').value = '—';
    document.getElementById('campoRecarga').value = '—';
    document.getElementById('campoComision').value = '—';
    configurarDn('');
  }

  // Cierra la lista de resultados si se hace click fuera del buscador
  document.addEventListener('click', function (e) {
    var buscador = document.getElementById('buscarIcc');
    var lista = document.getElementById('listaIcc');
    if (buscador && lista && e.target !== buscador && !lista.contains(e.target)) {
      lista.classList.add('hidden');
    }
  });

  <?php if (!empty($error) && !empty($abrirModal)): ?>
    // Si hubo un error al guardar la venta, reabrimos el modal
    abrirModalVenta();
  <?php endif; ?>
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>