<?php require __DIR__ . '/../layout/header.php'; ?>
<?php
  $h = function ($v) { return ($v === null || $v === '') ? '—' : htmlspecialchars((string) $v); };
  // Cada dato lleva su ícono para copiarlo de forma individual
  $iconoCopiar = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 ico-copiar">'
               . '<rect x="9" y="9" width="11" height="11" rx="2"></rect><path d="M5 15V6a2 2 0 012-2h9" stroke-linecap="round"></path></svg>'
               . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="w-4 h-4 ico-ok hidden text-green-600">'
               . '<path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
  $fila = function ($et, $val) use ($h, $iconoCopiar) {
      $hay = !($val === null || $val === '');
      echo '<div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-1">'
         . '<dt class="text-slate-500 text-sm">' . $et . '</dt>'
         . '<dd class="text-slate-800 text-sm font-medium sm:text-right flex items-center sm:justify-end gap-2">'
         . '<span class="break-words min-w-0">' . $h($val) . '</span>'
         . ($hay ? '<button type="button" class="btn-copiar shrink-0 text-slate-400 hover:text-indigo-600 transition" '
                 . 'data-copiar="' . htmlspecialchars((string) $val, ENT_QUOTES) . '" title="Copiar ' . htmlspecialchars(strip_tags($et), ENT_QUOTES) . '" '
                 . 'aria-label="Copiar ' . htmlspecialchars(strip_tags($et), ENT_QUOTES) . '">' . $iconoCopiar . '</button>' : '')
         . '</dd></div>';
  };
  // Valores del formulario de Captura (si hubo error se conservan los enviados)
  $f = function ($k) use ($s, $form) {
      return htmlspecialchars((string) (($form !== null && array_key_exists($k, $form)) ? $form[$k] : ($s[$k] ?? '')));
  };
  $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';
  $label = 'block text-sm font-medium text-slate-700 mb-1';

  $etiquetasSns = ['MOVISTAR' => 'Movistar', 'AT&T' => 'AT&T', 'TELCEL' => 'Telcel', 'BAIT' => 'BAIT'];
  $esEsim     = $s['tipo_sim'] === 'ESIM';
  $esInmediata = $s['tipo_sim'] === 'ENTREGA_INMEDIATA';
  $port       = $s['tipo_tramite'] === 'PORTABILIDAD';
  $realizada  = $s['estado'] === 'REALIZADA';
  $recibido   = $s['comprobante_estado'] === 'RECIBIDO';
  $rechazada  = $s['estado'] === 'RECHAZADA';
  $listaNegra = $rechazada && $s['motivo_rechazo'] === 'LISTA_NEGRA';
  $motivoTxt  = $s['motivo_rechazo'] === 'LISTA_NEGRA' ? 'Lista negra' : 'Datos personales erróneos';
  // El asesor dueño puede corregir los datos si el rechazo fue por datos personales erróneos
  $puedeCorregir = !$esCaptura && empty($soloLectura) && $rechazada && $s['motivo_rechazo'] === 'DATOS_PERSONALES_ERRONEOS';
  // El comprobante se carga una sola vez: solo mientras esté Pendiente (y no en lista negra)
  $puedeSubirComprobante = !$recibido && !$listaNegra && in_array($_SESSION['rol'], ['VENDEDOR', 'ADMIN'], true);
  $volver = !empty($esEncargadoUno) ? 'pospago/movistar' : (($esCaptura || !empty($soloLectura)) ? 'pospago/solicitudes' : 'pospago/misSolicitudes');
?>

<div class="flex items-center justify-between mb-6 flex-wrap gap-3">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Solicitud <?= sprintf('POS-%06d', $s['id']) ?>
      <?php $esBaitS = ($s['compania_original'] ?? 'MOVISTAR') === 'BAIT'; ?>
      <span class="ml-2 align-middle inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $esBaitS ? 'bg-orange-100 text-orange-700' : 'bg-sky-100 text-sky-700' ?>"><?= $esBaitS ? 'BAIT' : 'MOVISTAR' ?></span>
    </h2>
    <p class="text-sm text-slate-500 mt-1">
      Creada el <?= htmlspecialchars(date('d/m/Y', strtotime($s['fecha_creacion']))) ?> · Asesor: <?= $h($s['asesor_nombre']) ?>
    </p>
    <div class="flex flex-wrap gap-2 mt-2 text-xs">
      <span class="inline-block px-2 py-1 rounded-full font-semibold <?= $rechazada ? 'bg-red-100 text-red-700' : ($realizada ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700') ?>">
        Estado: <?= $rechazada ? 'Rechazada · ' . $motivoTxt : ($realizada ? 'Realizada' : 'Revisión') ?>
      </span>
      <span class="inline-block px-2 py-1 rounded-full font-semibold <?= $recibido ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600' ?>">
        Comprobante: <?= $recibido ? 'Recibido' : 'Pendiente' ?>
      </span>
    </div>
  </div>
  <a href="<?= url($volver) ?>" class="text-sm text-indigo-600 hover:underline">← Volver al listado</a>
</div>

<?php if (!empty($exito)): ?>
  <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-2"><?= htmlspecialchars($exito) ?></div>
<?php endif; ?>
<?php if (!empty($errores)): ?>
  <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
    <ul class="list-disc pl-5 space-y-0.5">
      <?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if ($rechazada): ?>
  <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3">
    <p class="font-semibold">Solicitud rechazada · <?= htmlspecialchars($motivoTxt) ?></p>
    <?php if (!empty($s['comentario_rechazo'])): ?><p class="mt-1 whitespace-pre-line"><?= htmlspecialchars((string) $s['comentario_rechazo']) ?></p><?php endif; ?>
    <p class="text-xs text-red-600 mt-2">
      <?= $h($s['usuario_rechazada']) ?><?= !empty($s['fecha_rechazo']) ? ' · ' . htmlspecialchars(date('d/m/Y H:i', strtotime($s['fecha_rechazo']))) : '' ?>
      <?php if ($listaNegra): ?> · Rechazo definitivo: no se procesa ni se envía a control_sim.<?php endif; ?>
    </p>
    <?php if ($puedeCorregir): ?>
      <p class="mt-2 font-medium">Corrige los datos del cliente en el formulario de abajo y reprocesa la solicitud.</p>
    <?php endif; ?>
  </div>
<?php elseif (!empty($s['fecha_reproceso']) && $s['estado'] === 'REVISION'): ?>
  <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-3">
    <p class="font-semibold">Solicitud corregida por el asesor y reprocesada el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($s['fecha_reproceso']))) ?>.</p>
    <?php if (!empty($s['comentario_rechazo'])): ?>
      <p class="mt-1 text-xs">Rechazo anterior (<?= htmlspecialchars($motivoTxt) ?>): <?= htmlspecialchars((string) $s['comentario_rechazo']) ?></p>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php
  // Config del envío a control_sim (para el modal de confirmación)
  $cfgControlSim = is_file(__DIR__ . '/../../config_control_sim.php') ? require __DIR__ . '/../../config_control_sim.php' : ['activo' => false];
?>
<?php if ($puedeCorregir): ?>
<form method="POST" action="<?= url('pospago/detalle/' . $s['id']) ?>" class="bg-white rounded-2xl shadow p-6 mb-6 space-y-6">
  <input type="hidden" name="accion" value="corregir">
  <div>
    <h3 class="font-semibold text-slate-800 mb-3">Corregir datos personales</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="md:col-span-2"><label class="<?= $label ?>">Nombre completo *</label>
        <input type="text" name="nombre_completo" value="<?= $f('nombre_completo') ?>" class="<?= $input ?> uppercase" required></div>
      <div><label class="<?= $label ?>">Estado de nacimiento *</label>
        <input type="text" name="estado_nacimiento" value="<?= $f('estado_nacimiento') ?>" class="<?= $input ?> uppercase" required></div>
      <div><label class="<?= $label ?>">Fecha de nacimiento *</label>
        <input type="date" name="fecha_nacimiento" min="1900-01-01" max="<?= date('Y-m-d') ?>" value="<?= $f('fecha_nacimiento') ?>" class="<?= $input ?>" required></div>
      <div><label class="<?= $label ?>">CURP *</label>
        <input type="text" name="curp" maxlength="18" value="<?= $f('curp') ?>" class="<?= $input ?> uppercase" required></div>
      <div><label class="<?= $label ?>">Correo (Gmail) *</label>
        <input type="email" name="correo" value="<?= $f('correo') ?>" class="<?= $input ?>" required></div>
      <div><label class="<?= $label ?>">Número de contacto *</label>
        <input type="text" name="telefono_contacto" maxlength="10" inputmode="numeric" value="<?= $f('telefono_contacto') ?>" class="<?= $input ?>"
               oninput="this.value=this.value.replace(/\D/g,'')" required></div>
    </div>
  </div>
  <div>
    <h3 class="font-semibold text-slate-800 mb-3">Domicilio de la INE</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="md:col-span-2"><label class="<?= $label ?>">Calle *</label>
        <input type="text" name="ine_calle" value="<?= $f('ine_calle') ?>" class="<?= $input ?> uppercase" required></div>
      <div><label class="<?= $label ?>">Número</label>
        <input type="text" name="ine_numero" value="<?= $f('ine_numero') ?>" class="<?= $input ?> uppercase"></div>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="<?= $label ?>">Manzana (MZ)</label>
          <input type="text" name="ine_mz" value="<?= $f('ine_mz') ?>" class="<?= $input ?> uppercase"></div>
        <div><label class="<?= $label ?>">Lote (LT)</label>
          <input type="text" name="ine_lt" value="<?= $f('ine_lt') ?>" class="<?= $input ?> uppercase"></div>
      </div>
      <div><label class="<?= $label ?>">Colonia *</label>
        <input type="text" name="ine_colonia" value="<?= $f('ine_colonia') ?>" class="<?= $input ?> uppercase" required></div>
      <div><label class="<?= $label ?>">Municipio *</label>
        <input type="text" name="ine_municipio" value="<?= $f('ine_municipio') ?>" class="<?= $input ?> uppercase" required></div>
      <div><label class="<?= $label ?>">Estado *</label>
        <input type="text" name="ine_estado" value="<?= $f('ine_estado') ?>" class="<?= $input ?> uppercase" required></div>
      <div><label class="<?= $label ?>">CP *</label>
        <input type="text" name="ine_cp" maxlength="5" inputmode="numeric" value="<?= $f('ine_cp') ?>" class="<?= $input ?>"
               oninput="this.value=this.value.replace(/\D/g,'')" required></div>
      <div class="md:col-span-2"><label class="<?= $label ?>">OCR de la INE * <span class="text-slate-400 font-normal">(12 o 13 dígitos)</span></label>
        <input type="text" name="ine_ocr" maxlength="13" inputmode="numeric" value="<?= $f('ine_ocr') ?>" class="<?= $input ?>"
               oninput="this.value=this.value.replace(/\D/g,'')" required></div>
    </div>
  </div>
  <div class="flex sm:justify-end">
    <button type="submit" data-confirmar="¿Guardar la corrección y volver a enviar la solicitud a Revisión?" class="font-medium rounded-lg bg-amber-600 hover:bg-amber-700 text-white transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Guardar corrección y reprocesar" aria-label="Guardar corrección y reprocesar"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M5 3h11l3 3v13a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z" stroke-linejoin="round"/><path d="M7 3v5h8V3M7 21v-7h10v7" stroke-linejoin="round"/></svg><span>Guardar corrección y reprocesar</span></button>
  </div>
</form>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

  <?php if (!$puedeCorregir): ?>
  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-2">Datos personales</h3>
    <dl class="divide-y divide-slate-100">
      <?php $fila('Nombre completo', $s['nombre_completo']);
            $fila('Estado de nacimiento', $s['estado_nacimiento']);
            $fila('Fecha de nacimiento', !empty($s['fecha_nacimiento']) ? date('d/m/Y', strtotime($s['fecha_nacimiento'])) : null);
            $fila('CURP', $s['curp']);
            $fila('Correo', $s['correo']);
            $fila('Número de contacto', $s['telefono_contacto']); ?>
    </dl>
  </section>

  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-2">Domicilio de la INE</h3>
    <dl class="divide-y divide-slate-100">
      <?php $fila('Calle', $s['ine_calle']);
            $fila('Número', $s['ine_numero']);
            $fila('Manzana (MZ)', $s['ine_mz']);
            $fila('Lote (LT)', $s['ine_lt']);
            $fila('Colonia', $s['ine_colonia']);
            $fila('Municipio', $s['ine_municipio']);
            $fila('Estado', $s['ine_estado']);
            $fila('CP', $s['ine_cp']);
            $fila('OCR', $s['ine_ocr']); ?>
    </dl>
  </section>
  <?php endif; ?>

  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-2">SIM · <?= $esEsim ? 'eSIM' : ($esInmediata ? 'Entrega inmediata' : 'Física (entrega a domicilio)') ?></h3>
    <dl class="divide-y divide-slate-100">
      <?php if (!empty($s['imei'])) $fila('IMEI del equipo', $s['imei']);
            if ($esEsim && $esBaitS) {
              $fila('ICC', $s['icc']);
              $fila('Número asignado', $s['numero_asignado']);
            } elseif ($esEsim) {
              $fila('Modelo del equipo', $s['modelo_equipo']);
            } elseif ($esInmediata) {
              $fila('ICC', $s['icc']);
            } else {
              $fila('Calle', $s['entrega_calle']);
              $fila('Número', $s['entrega_numero']);
              $fila('Manzana (MZ)', $s['entrega_mz']);
              $fila('Lote (LT)', $s['entrega_lt']);
              $fila('Colonia', $s['entrega_colonia']);
              $fila('Municipio', $s['entrega_municipio']);
              $fila('Estado', $s['entrega_estado']);
              $fila('CP', $s['entrega_cp']);
              $fila('Entre calle 1', $s['entrega_entre_calle1']);
              $fila('Entre calle 2', $s['entrega_entre_calle2']);
              $fila('Referencias', $s['entrega_referencias']);
            } ?>
    </dl>
  </section>

  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-2">Trámite y plan</h3>
    <dl class="divide-y divide-slate-100">
      <?php $fila('Tipo de trámite', $port ? 'Portabilidad' : 'Prepago');
            $fila('Plan', $s['plan_nombre']);
            $fila('Precio mensual', '$' . number_format($s['plan_precio'], 2));
            $fila('Comisión', '$' . number_format($s['plan_comision'], 2));
            if ($port) {
              $fila('Número a portar', $s['numero_a_portar']);
              $fila('NIP de portabilidad', $s['nip']);
            } ?>
    </dl>
  </section>

  <!-- ===== Comprobante de pago ===== -->
  <section class="bg-white rounded-2xl shadow p-6 <?= $esCaptura ? '' : 'lg:col-span-2' ?>">
    <h3 class="font-semibold text-slate-800 mb-3">Comprobante de pago</h3>
    <?php if ($recibido): ?>
      <a href="<?= url('pospago/comprobante/' . $s['id']) ?>" target="_blank" rel="noopener">
        <img src="<?= url('pospago/comprobante/' . $s['id']) ?>" alt="Comprobante de pago"
             class="max-h-72 rounded-lg border border-slate-200 bg-slate-50">
      </a>
      <?php if (!empty($s['comprobante_fecha'])): ?>
        <p class="text-xs text-slate-400 mt-2">Recibido el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($s['comprobante_fecha']))) ?></p>
      <?php endif; ?>
    <?php else: ?>
      <p class="text-sm text-slate-500">Aún no se ha adjuntado el comprobante (pendiente).</p>
    <?php endif; ?>

    <?php if ($puedeSubirComprobante): ?>
      <form method="POST" action="<?= url('pospago/subirComprobante/' . $s['id']) ?>" enctype="multipart/form-data"
            class="mt-4 flex flex-col sm:flex-row gap-2 sm:items-center" id="formComprobante">
        <input type="file" name="comprobante" id="archivoComprobante" accept="image/jpeg,image/png,image/webp" required
               class="text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium hover:file:bg-indigo-100">
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Subir comprobante" aria-label="Subir comprobante"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 15V3m0 0l-4 4m4-4l4 4" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Subir comprobante</span></button>
      </form>
      <p class="text-xs text-slate-400 mt-1">JPG, PNG o WEBP, máximo 5 MB. Solo se puede cargar una vez.</p>
      <script>
        document.getElementById('formComprobante').addEventListener('submit', function (e) {
          var f = document.getElementById('archivoComprobante').files[0];
          if (!f) return;
          if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1 || f.size > 5 * 1024 * 1024) {
            e.preventDefault();
            alert('El comprobante debe ser JPG, PNG o WEBP de máximo 5 MB.');
          }
        });
      </script>
    <?php elseif ($recibido && in_array($_SESSION['rol'], ['VENDEDOR', 'ADMIN'], true)): ?>
      <p class="text-xs text-slate-400 mt-3">El comprobante ya fue recibido; solo se puede cargar una vez.</p>
    <?php endif; ?>
  </section>

  <?php if ($esCaptura): ?>
  <section class="bg-white rounded-2xl shadow p-6 <?= $rechazada ? 'lg:col-span-2' : '' ?>">
    <h3 class="font-semibold text-slate-800 mb-3">INE</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <?php foreach (['frente' => 'Frente', 'reverso' => 'Reverso'] as $lado => $et): ?>
        <figure>
          <figcaption class="text-xs text-slate-500 mb-1"><?= $et ?></figcaption>
          <a href="<?= url('pospago/ine/' . $s['id'] . '/' . $lado) ?>" target="_blank" rel="noopener">
            <img src="<?= url('pospago/ine/' . $s['id'] . '/' . $lado) ?>" alt="INE <?= $et ?>"
                 class="w-full rounded-lg border border-slate-200 bg-slate-50">
          </a>
        </figure>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if (!$rechazada): ?>
  <!-- ===== Información operativa y seguimiento (solo Captura) ===== -->
  <section class="bg-white rounded-2xl shadow p-6 lg:col-span-2">
    <h3 class="font-semibold text-slate-800 mb-1">Información operativa</h3>
    <p class="text-xs text-slate-400 mb-4">
      <?php if ($realizada): ?>
        Realizada por <?= $h($s['usuario_realizada']) ?> el <?= !empty($s['fecha_realizada']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($s['fecha_realizada']))) : '—' ?>.
        Puedes seguir actualizando el seguimiento.
      <?php else: ?>
        Para marcarla como Realizada se requiere el número de orden<?= $port ? '' : ' y el número prepago asignado' ?>. El ICC es opcional.
      <?php endif; ?>
    </p>

    <form method="POST" action="<?= url('pospago/detalle/' . $s['id']) ?>" class="space-y-6" id="formOperativo">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="<?= $label ?>">ICC <span class="text-slate-400 font-normal">(opcional)</span></label>
          <input type="text" name="icc" maxlength="22" value="<?= $f('icc') ?>" class="<?= $input ?> uppercase">
        </div>
        <div>
          <label class="<?= $label ?>">Número de orden <?= $realizada ? '' : '*' ?></label>
          <input type="text" name="numero_orden" maxlength="40" value="<?= $f('numero_orden') ?>" class="<?= $input ?> uppercase">
        </div>

        <?php if ($port): ?>
          <div class="md:col-span-2">
            <label class="<?= $label ?>">Número a portar <span class="text-slate-400 font-normal">(capturado por el vendedor)</span></label>
            <input type="text" readonly tabindex="-1" value="<?= $h($s['numero_asignado'] ?: $s['numero_a_portar']) ?>"
                   class="<?= $input ?> bg-slate-100 text-slate-600 cursor-not-allowed">
          </div>
        <?php else: ?>
          <div class="md:col-span-2">
            <label class="<?= $label ?>">Número prepago asignado <?= $realizada ? '' : '*' ?> <span class="text-slate-400 font-normal">(línea nueva, 10 dígitos)</span></label>
            <input type="text" name="numero_asignado" maxlength="10" inputmode="numeric" value="<?= $f('numero_asignado') ?>" class="<?= $input ?>"
                   oninput="this.value=this.value.replace(/\D/g,'')">
          </div>
        <?php endif; ?>
      </div>

      <div class="border-t border-slate-100 pt-4">
        <h4 class="font-medium text-slate-700 mb-1 text-sm">Filtros de validación de pago </h4>
        <p class="text-xs text-slate-400 mb-3">Estatus → Vinculación → SNS → Llamadas. Cada filtro se habilita cuando el anterior se cumple.</p>
        <?php
          $estDis = $realizada ? '' : 'disabled';
          $estCls = $realizada ? '' : 'bg-slate-100 text-slate-500 cursor-not-allowed';
          $etqVinc = ['VINCULADO' => 'Vinculado', 'NO VINCULADO' => 'No vinculado'];
        ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="<?= $label ?>">1 · Estatus actual</label>
            <input type="text" name="estatus_actual" maxlength="30" value="<?= $f('estatus_actual') ?>" placeholder="ACTIVO" <?= $estDis ?>
                   oninput="this.value=this.value.toUpperCase()" class="<?= $input ?> <?= $estCls ?>">
          </div>
          <?php if (empty($esBaitS)): ?>
          <div>
            <label class="<?= $label ?>">1 · Estatus pago</label>
            <input type="text" name="estatus_pago" maxlength="30" value="<?= $f('estatus_pago') ?>" placeholder="CORRIENTE" <?= $estDis ?>
                   oninput="this.value=this.value.toUpperCase()" class="<?= $input ?> <?= $estCls ?>">
          </div>
          <?php endif; ?>
          <p class="md:col-span-2 -mt-2 text-xs text-slate-400">
            <?php if (!$realizada): ?>
              La gestión de estatus se habilita cuando la solicitud esté Realizada.
            <?php else: ?>
              Pasa a vinculación solo con <strong>ACTIVO</strong><?= empty($esBaitS) ? ' y <strong>CORRIENTE</strong>' : ' (BAIT: no usa estatus pago; se gestiona por ICC)' ?>.
              <?php if (!empty($s['movistar_actualizado'])): ?>Última actualización: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($s['movistar_actualizado']))) ?>.<?php endif; ?>
            <?php endif; ?>
          </p>
          <div>
            <label class="<?= $label ?>">2 · Vinculación</label>
            <input type="text" readonly tabindex="-1"
                   value="<?= htmlspecialchars($etqVinc[$s['gestion_vinculacion'] ?? ''] ?? 'Sin gestionar') ?>"
                   class="<?= $input ?> bg-slate-100 text-slate-600 cursor-not-allowed">
            <?php if (!empty($s['gestion_fecha_vinculacion'])): ?>
              <p class="text-xs text-slate-400 mt-1">Gestionó <?= $h($s['gestion_usuario_vinculacion']) ?> el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($s['gestion_fecha_vinculacion']))) ?>.</p>
            <?php else: ?>
              <p class="text-xs text-slate-400 mt-1">Se gestiona en Pospago → Gestión → Vinculación (API o archivo).</p>
            <?php endif; ?>
          </div>
          <div>
            <label class="<?= $label ?>">3 · Compañía telefónica (SNS)</label>
            <input type="text" readonly tabindex="-1"
                   value="<?= htmlspecialchars($etiquetasSns[$s['compania_telefonica_sns'] ?? ''] ?? 'Sin definir') ?>"
                   class="<?= $input ?> bg-slate-100 text-slate-600 cursor-not-allowed">
            <p class="text-xs text-slate-400 mt-1">Se gestiona en Pospago → Gestión → SNS.</p>
          </div>
          <div>
            <label class="<?= $label ?>">4 · Gestión de llamada</label>
            <input type="text" readonly tabindex="-1"
                   value="<?= htmlspecialchars(!empty($s['gestion_llamada']) ? str_replace('_', ' ', $s['gestion_llamada']) : 'Sin gestionar') ?>"
                   class="<?= $input ?> bg-slate-100 text-slate-600 cursor-not-allowed">
            <?php if (!empty($s['fecha_gestion_llamada_pago'])): ?>
              <p class="text-xs text-slate-400 mt-1">Gestionó <?= $h($s['usuario_gestion_llamada']) ?> el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($s['fecha_gestion_llamada_pago']))) ?>.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3">
        <button type="submit" name="accion" value="guardar"
                class="font-medium rounded-lg bg-slate-800 hover:bg-slate-700 text-white transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Guardar cambios" aria-label="Guardar cambios"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M5 3h11l3 3v13a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z" stroke-linejoin="round"/><path d="M7 3v5h8V3M7 21v-7h10v7" stroke-linejoin="round"/></svg><span>Guardar cambios</span></button>
        <?php if (!$realizada): ?>
          <button type="button" onclick="abrirRechazoPospago()"
                  class="font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Rechazar" aria-label="Rechazar"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Rechazar</span></button>
          <?php if (!empty($cfgControlSim['activo'])): ?>
            <button type="button" onclick="abrirModalControlSim()"
                    class="font-medium rounded-lg bg-green-600 hover:bg-green-700 text-white transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Guardar y marcar como Realizada" aria-label="Guardar y marcar como Realizada"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Guardar y marcar como Realizada</span></button>
          <?php else: ?>
            <button type="submit" name="accion" value="realizar"
                    data-confirmar="¿Marcar la solicitud como Realizada? Se guardarán los datos capturados." class="font-medium rounded-lg bg-green-600 hover:bg-green-700 text-white transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Guardar y marcar como Realizada" aria-label="Guardar y marcar como Realizada"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Guardar y marcar como Realizada</span></button>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </form>
  </section>
  <?php endif; /* !rechazada */ ?>
  <?php endif; /* esCaptura */ ?>

  <?php
    // ===== Seguimiento del primer pago (recordatorio por WhatsApp) =====
    $diasSeg   = (int) SolicitudPospago::DIAS_SEGUIMIENTO;
    $diasCrea  = (int) floor((strtotime(date('Y-m-d')) - strtotime($s['fecha_creacion'])) / 86400);
    $tieneEvid = !empty($s['seguimiento_public_id']);
    $aplicaSeg = $realizada && !empty($s['numero_asignado']) && $diasCrea >= $diasSeg;
  ?>
  <?php if ($tieneEvid || $aplicaSeg): ?>
  <section class="bg-white rounded-2xl shadow p-6 lg:col-span-2">
    <div class="flex items-start justify-between gap-3 flex-wrap mb-3">
      <div>
        <h3 class="font-semibold text-slate-800">Seguimiento del primer pago</h3>
        <p class="text-xs text-slate-400 mt-0.5">Recordatorio por WhatsApp al número asignado, a partir de <?= $diasSeg ?> días de la fecha de creación.</p>
      </div>
      <?php if ($tieneEvid): ?>
        <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Evidencia cargada</span>
      <?php elseif (!empty($s['fecha_confirmacion_seguimiento'])): ?>
        <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">Enterado · falta evidencia</span>
      <?php else: ?>
        <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Sin confirmar por el vendedor</span>
      <?php endif; ?>
    </div>
    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm mb-4">
      <div><dt class="text-xs text-slate-500">Días desde la creación</dt><dd class="text-slate-800"><?= $diasCrea ?></dd></div>
      <div><dt class="text-xs text-slate-500">Aviso confirmado (Enterado)</dt><dd class="text-slate-800"><?= !empty($s['fecha_confirmacion_seguimiento']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($s['fecha_confirmacion_seguimiento']))) : '—' ?></dd></div>
      <div><dt class="text-xs text-slate-500">Evidencia cargada</dt><dd class="text-slate-800"><?= !empty($s['seguimiento_fecha']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($s['seguimiento_fecha']))) : '—' ?></dd></div>
    </dl>
    <?php if ($tieneEvid): ?>
      <a href="<?= url('pospago/evidenciaSeguimiento/' . $s['id']) ?>" target="_blank" rel="noopener" class="inline-block group relative"
         data-visor-imagen data-visor-titulo="Captura de WhatsApp · <?= sprintf('POS-%06d', $s['id']) ?> · <?= htmlspecialchars($s['nombre_completo']) ?>"
         title="Ver captura">
        <img src="<?= url('pospago/evidenciaSeguimiento/' . $s['id']) ?>" alt="Captura de la conversación de WhatsApp"
             class="max-h-64 rounded-lg border border-slate-200 bg-slate-50 cursor-zoom-in transition group-hover:opacity-90">
        <span class="absolute bottom-2 right-2 rounded-md bg-slate-900/70 px-2 py-1 text-xs text-white">Clic para ampliar</span>
      </a>
      <?php require __DIR__ . '/../layout/_visor_imagen.php'; ?>
    <?php elseif (($_SESSION['rol'] ?? '') === 'VENDEDOR'): ?>
      <a href="<?= url('pospago/seguimiento') ?>" class="text-sm text-indigo-600 hover:underline">Ir a Seguimiento de pagos para enviar el recordatorio y adjuntar la captura →</a>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</div>

<?php if (!$realizada && !$rechazada && $esCaptura): ?>
<!-- Modal: rechazar la solicitud -->
<div id="modalRechazoPospago" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 p-4 overflow-y-auto">
  <form method="POST" action="<?= url('pospago/detalle/' . $s['id']) ?>"
        class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-4 sm:p-6 relative">
    <input type="hidden" name="accion" value="rechazar">
    <button type="button" onclick="cerrarRechazoPospago()"
            class="absolute top-3 right-3 text-slate-400 hover:text-slate-600 text-xl leading-none" aria-label="Cerrar">&times;</button>
    <h3 class="text-lg font-bold text-slate-800 mb-1 pr-6">Rechazar solicitud</h3>
    <p class="text-sm text-slate-500 mb-4">Elige el motivo del rechazo.</p>
    <div class="space-y-3">
      <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3 cursor-pointer hover:bg-slate-50">
        <input type="radio" name="motivo_rechazo" value="DATOS_PERSONALES_ERRONEOS" class="mt-1" required
               <?= (($form['motivo_rechazo'] ?? '') === 'DATOS_PERSONALES_ERRONEOS') ? 'checked' : '' ?>>
        <span><span class="block text-sm font-medium text-slate-800">Datos personales erróneos</span>
          <span class="block text-xs text-slate-500">El asesor podrá corregir los datos del cliente y reprocesar la solicitud.</span></span>
      </label>
      <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-3 cursor-pointer hover:bg-slate-50">
        <input type="radio" name="motivo_rechazo" value="LISTA_NEGRA" class="mt-1"
               <?= (($form['motivo_rechazo'] ?? '') === 'LISTA_NEGRA') ? 'checked' : '' ?>>
        <span><span class="block text-sm font-medium text-slate-800">Lista negra</span>
          <span class="block text-xs text-slate-500">Rechazo definitivo: queda en estatus Rechazada y no se envía a control_sim.</span></span>
      </label>
    </div>
    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3 pt-4">
      <button type="button" onclick="cerrarRechazoPospago()"
              class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">Cancelar</button>
      <button type="submit" class="px-5 py-2.5 text-sm font-medium rounded-lg bg-red-600 hover:bg-red-700 text-white transition">Confirmar rechazo</button>
    </div>
  </form>
</div>
<script>
  function abrirRechazoPospago() { var m = document.getElementById('modalRechazoPospago'); m.classList.remove('hidden'); m.classList.add('flex'); }
  function cerrarRechazoPospago() { var m = document.getElementById('modalRechazoPospago'); m.classList.add('hidden'); m.classList.remove('flex'); }
  <?php if (!empty($errores) && ($form['accion'] ?? '') === 'rechazar'): ?>abrirRechazoPospago();<?php endif; ?>
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') cerrarRechazoPospago(); });
</script>
<?php endif; ?>

<?php if (!$realizada && !$rechazada && $esCaptura && !empty($cfgControlSim['activo'])): ?>
<!-- Modal: confirmar los datos que se enviarán a control_sim -->
<div id="modalControlSim" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 p-4 overflow-y-auto">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-4 sm:p-6 relative max-h-[90vh] overflow-y-auto">
    <button type="button" onclick="cerrarModalControlSim()"
            class="absolute top-3 right-3 text-slate-400 hover:text-slate-600 text-xl leading-none" aria-label="Cerrar">&times;</button>
    <h3 class="text-lg font-bold text-slate-800 mb-1 pr-6">Confirmar datos para control_sim</h3>
    <p class="text-sm text-slate-500 mb-4">Al confirmar, la solicitud se marca como Realizada y se envían estos datos a <strong><?= htmlspecialchars($cfgControlSim['tabla']) ?></strong>.</p>
    <dl id="listaControlSim" class="divide-y divide-slate-100 text-sm"></dl>
    <p id="avisoIccControlSim" class="hidden mt-3 text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">
      El ICC está pendiente: se enviará vacío y se actualizará en control_sim cuando se cargue.
    </p>
    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3 pt-4">
      <button type="button" onclick="cerrarModalControlSim()"
              class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">Cancelar</button>
      <button type="button" id="btnConfirmarControlSim" onclick="confirmarControlSim()"
              class="px-5 py-2.5 text-sm font-medium rounded-lg bg-green-600 hover:bg-green-700 text-white transition">Confirmar y enviar</button>
    </div>
  </div>
</div>
<script>
  (function () {
    var COLUMNAS = <?= json_encode($cfgControlSim['columnas'], JSON_UNESCAPED_UNICODE) ?>;   // destino => campo
    var FIJOS    = <?= json_encode($cfgControlSim['fijos'], JSON_UNESCAPED_UNICODE) ?>;
    var SOL = <?= json_encode([
        'nombre_completo' => $s['nombre_completo'], 'asesor_nombre' => $s['asesor_nombre'],
        'plan_precio' => $s['plan_precio'], 'plan_nombre' => $s['plan_nombre'],
        'fecha_creacion' => $s['fecha_creacion'],
        'numero_asignado' => ($s['numero_asignado'] ?: ($port ? $s['numero_a_portar'] : '')),
        'icc' => $s['icc'], 'numero_orden' => $s['numero_orden'],
        'compania_original' => $s['compania_original'] ?? 'MOVISTAR',
    ], JSON_UNESCAPED_UNICODE) ?>;
    var ES_PORT = <?= $port ? 'true' : 'false' ?>;

    function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    function fecha(v) { var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(v || ''); return m ? m[3] + '/' + m[2] + '/' + m[1] : v; }

    // Valores actuales (lo capturado en el formulario, aunque aún no se haya guardado)
    function valorActual(campo) {
        var f = document.getElementById('formOperativo');
        if (campo === 'icc' || campo === 'numero_orden' || (campo === 'numero_asignado' && !ES_PORT)) {
            var el = f.elements[campo];
            return el ? el.value.trim().toUpperCase() : '';
        }
        var v = SOL[campo];
        return (v === null || v === undefined) ? '' : String(v);
    }

    window.abrirModalControlSim = function () {
        var html = '', iccVacio = false;
        Object.keys(COLUMNAS).forEach(function (col) {
            var campo = COLUMNAS[col], v = valorActual(campo), txt;
            if (v === '') {
                if (campo === 'icc') { iccVacio = true; txt = '<span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">PENDIENTE</span>'; }
                else { txt = '<span class="text-red-600 font-medium">— falta —</span>'; }
            } else {
                txt = esc(campo === 'fecha_creacion' ? fecha(v) : (campo === 'plan_precio' ? '$' + Number(v).toFixed(2) : v));
            }
            html += '<div class="py-2 flex justify-between gap-4"><dt class="text-slate-500">' + esc(col) + '</dt><dd class="font-medium text-slate-800 text-right break-all">' + txt + '</dd></div>';
        });
        Object.keys(FIJOS).forEach(function (col) {
            html += '<div class="py-2 flex justify-between gap-4"><dt class="text-slate-500">' + esc(col) + '</dt><dd class="font-medium text-slate-800 text-right">' + esc(FIJOS[col]) + '</dd></div>';
        });
        document.getElementById('listaControlSim').innerHTML = html;
        document.getElementById('avisoIccControlSim').classList.toggle('hidden', !iccVacio);
        var m = document.getElementById('modalControlSim');
        m.classList.remove('hidden'); m.classList.add('flex');
    };
    window.cerrarModalControlSim = function () {
        var m = document.getElementById('modalControlSim');
        m.classList.add('hidden'); m.classList.remove('flex');
    };
    window.confirmarControlSim = function () {
        var f = document.getElementById('formOperativo');
        document.getElementById('btnConfirmarControlSim').disabled = true;
        var h = document.createElement('input');
        h.type = 'hidden'; h.name = 'accion'; h.value = 'realizar';
        f.appendChild(h);
        f.submit();
    };
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') window.cerrarModalControlSim(); });
  })();
</script>
<?php endif; ?>

<script>
  // Copiar un dato individual (ícono junto a cada valor)
  (function () {
    function copiar(texto) {
      if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(texto);
      return new Promise(function (ok, fail) {
        var t = document.createElement('textarea');
        t.value = texto; t.style.position = 'fixed'; t.style.opacity = '0';
        document.body.appendChild(t); t.select();
        try { document.execCommand('copy') ? ok() : fail(); } catch (e) { fail(e); }
        document.body.removeChild(t);
      });
    }
    document.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('.btn-copiar') : null;
      if (!b) return;
      copiar(b.getAttribute('data-copiar')).then(function () {
        var c = b.querySelector('.ico-copiar'), k = b.querySelector('.ico-ok');
        c.classList.add('hidden'); k.classList.remove('hidden');
        setTimeout(function () { k.classList.add('hidden'); c.classList.remove('hidden'); }, 1200);
      }, function () { window.prompt('Copia el dato:', b.getAttribute('data-copiar')); });
    });
  })();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
