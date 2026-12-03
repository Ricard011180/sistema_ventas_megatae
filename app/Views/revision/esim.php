<?php require __DIR__ . '/../layout/header.php'; ?>

<?php
  // Tras una acción (POST) se vuelve a la misma página y búsqueda
  $qsPos = '&pagina=' . (int) $pg['pagina'] . ($q !== '' ? '&q=' . urlencode($q) : '');
  $motivosRechazo = [
    'SIN VINCULAR',
    'PENDIENTE DE RECARGA',
    'GARANTIA',
    'BUZON',
    'FUERA DE SERVICIO',
    'DISPONIBLE',   // libera la SIM para una nueva venta
  ];
?>

<!-- Estilos: en pantallas chicas (< 768px) la tabla se convierte en tarjetas -->
<style>
  @media (max-width: 767px) {
    .tabla-cards,
    .tabla-cards tbody { display: block; width: 100%; }
    .tabla-cards thead { display: none; }

    #tbodyRevision tr {
      display: block;
      background: #fff;
      border: 1px solid #e2e8f0;
      border-radius: 1rem;
      box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
      padding: .25rem 1rem;
      margin-bottom: .75rem;
    }
    /* Respeta el filtro del buscador (filas ocultas) */
    #tbodyRevision tr.hidden { display: none; }

    #tbodyRevision td {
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
    #tbodyRevision td:last-child { border-bottom: 0; }

    #tbodyRevision td[data-label]::before {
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
    #tbodyRevision td:not([data-label]) {
      display: block;
      text-align: center;
    }
  }
</style>

<div class="mb-4 sm:mb-6">
  <h2 class="text-xl sm:text-2xl font-bold text-slate-800">Revisión · SIM</h2>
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

<!-- Pestañas (scroll horizontal en pantallas chicas) -->
<div class="flex gap-2 mb-4 overflow-x-auto pb-1">
  <?php
    // Las pestañas visibles dependen del rol (las manda RevisionController)
    $tabs = $tabsVisibles ?? ['disponible' => 'Disponibles', 'pendiente' => 'Pendientes', 'exitoso' => 'Exitosos', 'rechazado' => 'Rechazados'];
    foreach ($tabs as $clave => $etiqueta):
      $activa = $tab === $clave;
  ?>
    <a href="<?= url('revision/esim') ?>&tab=<?= $clave ?>"
       class="shrink-0 whitespace-nowrap px-3 sm:px-4 py-2 rounded-lg text-sm font-medium transition
              <?= $activa ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' ?>">
      <?= $etiqueta ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- ===================== Buscador (servidor; se conserva al paginar) ===================== -->
<form method="GET" action="<?= url('revision/esim') ?>" id="formBuscadorRevision" data-sin-carga
      class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-3 mb-4">
  <input type="hidden" name="url" value="revision/esim">
  <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
  <div class="relative w-full sm:flex-1">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2"
         class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
      <circle cx="11" cy="11" r="7"></circle>
      <path d="M21 21l-4.35-4.35" stroke-linecap="round"></path>
    </svg>
    <input type="text" name="q" id="buscadorRevisionSrv" autocomplete="off" value="<?= htmlspecialchars($q) ?>"
           placeholder="Buscar por ICC o DN (Enter)"
           class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-9 py-2 text-sm
                  focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <?php if ($q !== ''): ?>
      <a data-cargar href="<?= url('revision/esim') ?>&tab=<?= htmlspecialchars($tab) ?>"
         class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-lg leading-none px-1"
         title="Limpiar búsqueda" aria-label="Limpiar búsqueda">&times;</a>
    <?php endif; ?>
  </div>
  <p class="text-sm text-slate-500"><?= (int) $pg['total'] ?> registro<?= $pg['total'] === 1 ? '' : 's' ?></p>
</form>
<script>
  // Busca solo al dejar de escribir (400 ms) para no recargar en cada tecla
  (function () {
    var i = document.getElementById('buscadorRevisionSrv'), t;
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
        <th class="px-4 py-3">ICC</th>
        <th class="px-4 py-3">DN</th>
        <th class="px-4 py-3">COMPAÑIA</th>
        <th class="px-4 py-3">PRODUCTO</th>
        <th class="px-4 py-3">ASESOR</th>
        <th class="px-4 py-3">FECHA VENTA</th>
        <th class="px-4 py-3">ESTATUS</th>
        <?php if ($tab === 'pendiente'): ?>
          <th class="px-4 py-3">ACCIÓN</th>
        <?php elseif ($tab === 'rechazado'): ?>
          <th class="px-4 py-3">MOTIVO RECHAZO</th>
          <th class="px-4 py-3">ACCIÓN</th>
        <?php elseif ($tab === 'exitoso'): ?>
          <th class="px-4 py-3">VALIDACIÓN PAGO</th>
          <th class="px-4 py-3">USUARIO</th>
          <th class="px-4 py-3">FECHA VALIDACIÓN</th>
        <?php endif; ?>
      </tr>
    </thead>
    <tbody id="tbodyRevision" class="divide-y divide-slate-100">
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

          // Texto sobre el que busca el filtro
          $textoBusqueda = implode(' ', [
            $c['icc'] ?? '',
            $c['dn'] ?? '',
          ]);
        ?>
        <tr class="fila-chip hover:bg-slate-50" data-buscar="<?= htmlspecialchars($textoBusqueda, ENT_QUOTES) ?>">
          <td data-label="ICC" class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($c['icc']) ?></td>
          <td data-label="DN" class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['dn'] ?? '—') ?></td>
          <td data-label="Compañía" class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['compania']) ?></td>
          <td data-label="Producto" class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['producto'] ?? '—') ?></td>
          <td data-label="Asesor" class="px-4 py-3 text-slate-600"><?= htmlspecialchars($c['asesor'] ?? '—') ?></td>
          <td data-label="Fecha venta" class="px-4 py-3 text-slate-500"><?= htmlspecialchars($c['fecha_registro_venta'] ?? '—') ?></td>
          <td data-label="Estatus" class="px-4 py-3">
            <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold <?= $claseEstatus ?>">
              <?= htmlspecialchars(str_replace('_', ' ', $c['estatus'])) ?>
            </span>
          </td>

          <?php if ($tab === 'pendiente'): ?>
            <td data-label="Acción" class="px-4 py-3">
              <div class="flex items-center gap-2">
                <form method="POST" action="<?= url('revision/esim') ?>&tab=pendiente<?= $qsPos ?>"
                      data-confirmar="¿Confirmas marcar el ICC <?= htmlspecialchars($c['icc'], ENT_QUOTES) ?> como EXITOSO? Esta acción no se puede deshacer." >
                  <input type="hidden" name="chip_id" value="<?= $c['id'] ?>">
                  <input type="hidden" name="accion" value="aprobar">
                  <button type="submit"
                          class="inline-flex items-center bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition justify-center px-4 py-2.5 text-sm gap-2" title="Exitoso" aria-label="Exitoso"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Exitoso</span></button>
                </form>

                <button type="button"
                        onclick="abrirModalRechazo('<?= $c['id'] ?>', '<?= htmlspecialchars(addslashes($c['icc']), ENT_QUOTES) ?>')"
                        class="inline-flex items-center bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition justify-center px-4 py-2.5 text-sm gap-2" title="Rechazar" aria-label="Rechazar"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Rechazar</span></button>
              </div>
            </td>

          <?php elseif ($tab === 'rechazado'): ?>
            <td data-label="Motivo" class="px-4 py-3 text-slate-600 max-w-xs md:min-w-[10rem] md:whitespace-normal"><?= htmlspecialchars($c['comentario_rechazo'] ?? '—') ?></td>
            <td data-label="Acción" class="px-4 py-3">
              <form method="POST" action="<?= url('revision/esim') ?>&tab=rechazado<?= $qsPos ?>"
                    data-confirmar="¿Confirmas marcar el ICC <?= htmlspecialchars($c['icc'], ENT_QUOTES) ?> como EXITOSO? Se entiende que el motivo del rechazo ya se solucionó. Esta acción no se puede deshacer." >
                <input type="hidden" name="chip_id" value="<?= $c['id'] ?>">
                <input type="hidden" name="accion" value="aprobar">
                <button type="submit"
                        class="inline-flex items-center bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition justify-center px-4 py-2.5 text-sm gap-2" title="Completar" aria-label="Completar"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Completar</span></button>
              </form>
            </td>

          <?php elseif ($tab === 'exitoso'): ?>
            <?php $valorPago = $c['validado_pago'] ?? ''; ?>
            <td data-label="Pago" class="px-4 py-3">
              <form method="POST" action="<?= url('revision/esim') ?>&tab=exitoso<?= $qsPos ?>"
                    class="flex items-center gap-2">
                <input type="hidden" name="chip_id" value="<?= $c['id'] ?>">
                <input type="hidden" name="accion" value="validar_pago">

                <select name="validado_pago" required
                        <?= $valorPago === 'VALIDADO' ? 'disabled title="Pago validado: ya no se puede modificar"' : '' ?>
                        onchange="this.classList.add('opacity-60','pointer-events-none'); this.form.submit();"
                        class="rounded-lg border border-slate-300 px-2 py-2 md:py-1.5 text-xs
                               focus:outline-none focus:ring-2 focus:ring-indigo-500
                               <?= $valorPago === 'VALIDADO' ? 'bg-green-50 text-green-700' : '' ?>
                               <?= $valorPago === 'RECHAZADO' ? 'bg-red-50 text-red-700' : '' ?>">
                  <option value="" disabled <?= $valorPago === '' ? 'selected' : '' ?>>SELECCIONAR</option>
                  <option value="VALIDADO"  <?= $valorPago === 'VALIDADO'  ? 'selected' : '' ?>>VALIDAR</option>
                  <option value="RECHAZADO" <?= $valorPago === 'RECHAZADO' ? 'selected' : '' ?>>RECHAZAR</option>
                </select>

                <?php if ($valorPago === 'VALIDADO'): ?>
                  <span class="text-xs text-slate-400" title="Pago validado: bloqueado"></span>
                <?php else: ?>
                <noscript>
                  <button type="submit"
                          class="bg-indigo-600 text-white text-xs font-medium rounded-lg px-3 py-1.5">Guardar</button>
                </noscript>
                <?php endif; ?>
              </form>
            </td>
            <td data-label="Validado por" class="px-4 py-3 text-slate-600">
              <?= htmlspecialchars($c['validado_usuario'] ?? '—') ?>
            </td>
            <td data-label="Fecha validación" class="px-4 py-3 text-slate-500">
              <?= !empty($c['fecha_validacion_pago'])
                    ? htmlspecialchars($c['fecha_validacion_pago'])
                    : '—' ?>
            </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>

      <?php
        // Columnas base de la tabla (ID, ICC, DN, Compañía, Producto, Asesor, Fecha venta, Estatus)
        $colspanBase = 8;
        if ($tab === 'pendiente') {
            $colspanBase += 1;
        } elseif ($tab === 'exitoso') {
            $colspanBase += 3;   // Validación de pago + Validado por + Fecha validación
        } elseif ($tab === 'rechazado') {
            $colspanBase += 2;
        }
      ?>
      <?php if (empty($chips)): ?>
        <tr><td colspan="<?= $colspanBase ?>" class="px-4 py-6 text-center text-slate-400"><?= $q !== "" ? "Sin resultados para \"" . htmlspecialchars($q) . "\"." : "No hay chips en esta pestaña." ?></td></tr>
      <?php endif; ?>

      <!-- Fila que se muestra cuando la búsqueda no encuentra nada -->
      <tr id="filaSinResultados" class="hidden">
        <td colspan="<?= $colspanBase ?>" class="px-4 py-6 text-center text-slate-400">
          Sin resultados para "<span id="textoSinResultados"></span>".
        </td>
      </tr>
    </tbody>
  </table>
</div>


<?php require __DIR__ . '/../layout/_paginacion.php'; ?>

<!-- ===================== Modal: Rechazar venta ===================== -->
<div id="modalRechazo"
     class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 p-4 overflow-y-auto">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-4 sm:p-6 relative max-h-[90vh] overflow-y-auto">

    <button type="button" onclick="cerrarModalRechazo()"
            class="absolute top-3 right-3 sm:top-4 sm:right-4 text-slate-400 hover:text-slate-600 text-xl leading-none">
      &times;
    </button>

    <h3 class="text-lg sm:text-xl font-bold text-slate-800 mb-1 pr-6">Rechazar venta</h3>
    <p class="text-sm text-slate-500 mb-4">
      ICC: <strong id="textoIccRechazo" class="break-all">—</strong>. Selecciona el motivo del rechazo.
    </p>
    <p id="avisoDisponible" class="hidden text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2 mb-3">
      Con <strong>DISPONIBLE</strong> la SIM se libera y podrá venderse de nuevo; esta venta se descarta.
    </p>

    <form method="POST" action="<?= url('revision/esim') ?>&tab=pendiente<?= $qsPos ?>" class="space-y-4">
      <input type="hidden" name="chip_id" id="campoChipIdRechazo" value="">
      <input type="hidden" name="accion" value="rechazar">

      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Motivo de rechazo</label>
        <select name="comentario_rechazado" id="selectMotivoRechazo" required
                onchange="document.getElementById('avisoDisponible').classList.toggle('hidden', this.value !== 'DISPONIBLE')"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-red-500">
          <option value="" disabled selected>SELECCIONAR</option>
          <?php foreach ($motivosRechazo as $motivo): ?>
            <option value="<?= htmlspecialchars($motivo, ENT_QUOTES) ?>">
              <?= htmlspecialchars($motivo) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3 pt-2">
        <button type="button" onclick="cerrarModalRechazo()"
                class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
          Cancelar
        </button>
        <button type="submit"
                class="bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
          Rechazar venta
        </button>
      </div>
    </form>
  </div>
</div>


<?php require __DIR__ . '/../layout/footer.php'; ?>

<!-- ===================== Visor del comprobante de pago ===================== -->
<div id="modalComprobante" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/80 px-4 py-6"
     onclick="if (event.target === this) cerrarComprobante()">
  <div class="relative max-w-5xl w-full">
    <div class="flex items-center justify-between mb-2 text-white text-sm gap-3">
      <span class="truncate">Comprobante · ICC <strong id="textoIccComprobante" class="break-all">—</strong></span>
      <span class="flex items-center gap-4 shrink-0">
        <a id="enlaceComprobante" href="#" target="_blank" rel="noopener" class="underline text-slate-200 hover:text-white">Abrir en pestaña nueva</a>
        <button type="button" onclick="cerrarComprobante()" class="text-2xl leading-none" aria-label="Cerrar">&times;</button>
      </span>
    </div>
    <p id="cargandoComprobante" class="text-center text-slate-200 text-sm py-10">Cargando…</p>
    <div id="barraZoom" class="hidden flex items-center justify-center gap-2 mb-2 text-white text-sm">
      <button type="button" onclick="zoomComprobante(-0.5)" class="bg-white/20 hover:bg-white/30 rounded-lg px-3 py-1 text-lg leading-none" aria-label="Alejar">−</button>
      <span id="textoZoom" class="w-14 text-center">100%</span>
      <button type="button" onclick="zoomComprobante(0.5)" class="bg-white/20 hover:bg-white/30 rounded-lg px-3 py-1 text-lg leading-none" aria-label="Acercar">+</button>
      <button type="button" onclick="zoomComprobante(0)" class="bg-white/20 hover:bg-white/30 rounded-lg px-3 py-1 text-xs">Restablecer</button>
      <button type="button" onclick="rotarComprobante()" class="bg-white/20 hover:bg-white/30 rounded-lg px-3 py-1 text-xs">Girar</button>
    </div>
    <div id="contenedorImg" class="overflow-auto max-h-[75vh] rounded-lg bg-black/30 text-center">
      <img id="imgComprobante" alt="Comprobante de pago" draggable="false"
           class="hidden mx-auto rounded-lg bg-white cursor-zoom-in"
           style="max-width:100%; transition:transform .15s; transform-origin:center top;">
    </div>
    <p id="errorComprobante" class="hidden text-center text-red-300 text-sm py-10">No se pudo cargar la imagen.</p>
  </div>
</div>

<script>
  var URL_COMPROBANTE = <?= json_encode(url('revision/comprobante') . '/') ?>;

  // La imagen se pide al servidor solo al abrir el visor
  function verComprobante(chipId, icc) {
    var modal = document.getElementById('modalComprobante');
    var img = document.getElementById('imgComprobante');
    var src = URL_COMPROBANTE + chipId;
    document.getElementById('textoIccComprobante').textContent = icc;
    document.getElementById('enlaceComprobante').href = src;
    document.getElementById('cargandoComprobante').classList.remove('hidden');
    document.getElementById('errorComprobante').classList.add('hidden');
    img.classList.add('hidden');
    zoomNivel = 1; rotacion = 0; aplicarZoom();
    img.onload = function () {
      document.getElementById('cargandoComprobante').classList.add('hidden');
      img.classList.remove('hidden');
      document.getElementById('barraZoom').classList.remove('hidden');
    };
    img.onerror = function () {
      document.getElementById('cargandoComprobante').classList.add('hidden');
      document.getElementById('errorComprobante').classList.remove('hidden');
    };
    img.src = src;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  }
  // Lupa: zoom con botones, clic sobre la imagen o rueda del ratón (Ctrl no necesario)
  var zoomNivel = 1, rotacion = 0;
  function aplicarZoom() {
    var img = document.getElementById('imgComprobante');
    // Al girar 90/270° se ajusta el ancho para que no se corte
    img.style.width = (zoomNivel * 100) + '%';
    img.style.maxWidth = zoomNivel > 1 ? 'none' : '100%';
    img.style.maxHeight = zoomNivel > 1 ? 'none' : '70vh';
    img.style.transform = 'rotate(' + rotacion + 'deg)';
    img.style.margin = (rotacion % 180 !== 0) ? '12% auto' : '0 auto';
    img.style.cursor = zoomNivel > 1 ? 'zoom-out' : 'zoom-in';
    document.getElementById('textoZoom').textContent = Math.round(zoomNivel * 100) + '%';
  }
  function zoomComprobante(paso) {
    zoomNivel = paso === 0 ? 1 : Math.min(4, Math.max(1, zoomNivel + paso));
    aplicarZoom();
  }
  function rotarComprobante() { rotacion = (rotacion + 90) % 360; aplicarZoom(); }
  document.getElementById('imgComprobante').addEventListener('click', function () {
    zoomComprobante(zoomNivel > 1 ? 0 : 1);
  });
  document.getElementById('contenedorImg').addEventListener('wheel', function (e) {
    if (document.getElementById('imgComprobante').classList.contains('hidden')) return;
    if (e.deltaY < 0 || zoomNivel > 1) {
      e.preventDefault();
      zoomComprobante(e.deltaY < 0 ? 0.25 : -0.25);
    }
  }, { passive: false });

  function cerrarComprobante() {
    var modal = document.getElementById('modalComprobante');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.getElementById('imgComprobante').removeAttribute('src');
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      cerrarComprobante();
    }
  });

</script>
