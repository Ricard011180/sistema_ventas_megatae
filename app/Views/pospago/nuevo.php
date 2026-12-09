<?php require __DIR__ . '/../layout/header.php'; ?>
<?php
  $o = function ($k) use ($old) { return htmlspecialchars((string) ($old[$k] ?? '')); };
  $sel = function ($k, $v) use ($old) { return (($old[$k] ?? '') === (string) $v) ? 'checked' : ''; };
  $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';
  $label = 'block text-sm font-medium text-slate-700 mb-1';
  $miId  = (int) ($_SESSION['usuario_id'] ?? 0);
  $asesorSel = (int) ($old['asesor_id'] ?? $miId);
  $companiaSel = in_array($old['compania_original'] ?? '', ['MOVISTAR', 'BAIT'], true) ? $old['compania_original'] : 'MOVISTAR';
?>

<div class="mb-6">
  <h2 class="text-2xl font-bold text-slate-800">Pospago · Nueva solicitud</h2>
  <p class="text-sm text-slate-500 mt-1">Captura los datos del cliente. Al guardar se genera el ID de solicitud.</p>
</div>

<?php if (!empty($errores)): ?>
  <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
    <p class="font-semibold mb-1">Revisa lo siguiente:</p>
    <ul class="list-disc pl-5 space-y-0.5">
      <?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<style>
  /* Se ve y se guarda en mayúsculas (el correo queda en minúsculas) */
  #formPospago input[type=text], #formPospago textarea { text-transform: uppercase; }
</style>

<form method="POST" action="<?= url('pospago/nuevo') ?>" enctype="multipart/form-data" class="space-y-6" id="formPospago" novalidate>

  <!-- ===== Compañía ===== -->
  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-1">Compañía</h3>
    <p class="text-sm text-slate-500 mb-4">Los datos que se piden y los planes cambian según la compañía.</p>
    <div class="grid grid-cols-2 gap-3 max-w-md">
      <?php foreach (['MOVISTAR' => 'Movistar', 'BAIT' => 'BAIT'] as $val => $txt): ?>
        <label class="cursor-pointer border border-slate-200 rounded-xl px-4 py-3 text-center font-semibold text-slate-700 hover:border-indigo-400 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-700">
          <input type="radio" name="compania_original" value="<?= $val ?>" class="sr-only" onchange="actualizarCompania()"
                 <?= $companiaSel === $val ? 'checked' : '' ?>>
          <?= $txt ?>
        </label>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ===== Datos personales ===== -->
  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-4">Datos personales</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="md:col-span-2">
        <label class="<?= $label ?>">Nombre completo *</label>
        <input type="text" name="nombre_completo" required value="<?= $o('nombre_completo') ?>" class="<?= $input ?>">
      </div>
      <div>
        <label class="<?= $label ?>">Estado de nacimiento *</label>
        <input type="text" name="estado_nacimiento" required value="<?= $o('estado_nacimiento') ?>" class="<?= $input ?>">
      </div>
      <div>
        <label class="<?= $label ?>">Fecha de nacimiento *</label>
        <input type="date" name="fecha_nacimiento" required min="1900-01-01" max="<?= date('Y-m-d') ?>"
               value="<?= $o('fecha_nacimiento') ?>" class="<?= $input ?>">
      </div>
      <div>
        <label class="<?= $label ?>">CURP * <span class="text-slate-400 font-normal">(18 caracteres)</span></label>
        <input type="text" name="curp" required maxlength="18" minlength="18" value="<?= $o('curp') ?>"
               class="<?= $input ?> uppercase" oninput="this.value=this.value.toUpperCase()">
      </div>
      <div>
        <label class="<?= $label ?>">Correo * <span class="text-slate-400 font-normal">(solo Gmail)</span></label>
        <input type="email" name="correo" required placeholder="usuario@gmail.com" value="<?= $o('correo') ?>" class="<?= $input ?>">
      </div>
      <div>
        <label class="<?= $label ?>">Número de contacto *</label>
        <input type="tel" name="telefono_contacto" id="telContacto" required maxlength="10" inputmode="numeric"
               value="<?= $o('telefono_contacto') ?>" class="<?= $input ?>">
      </div>
      <div class="md:col-span-2">
        <label class="<?= $label ?>">Asesor *</label>
        <?php if (($_SESSION['rol'] ?? '') === 'VENDEDOR'): ?>
          <!-- Asesor automático: el usuario que inició sesión -->
          <input type="text" readonly tabindex="-1"
                 value="<?php
                   $miNombre = $_SESSION['nombre'] ?? '';
                   foreach ($vendedores as $v) { if ((int) $v['usuario_id'] === $miId) { $miNombre = $v['nombre'] . ' ' . $v['apellido']; } }
                   echo htmlspecialchars(trim($miNombre));
                 ?>"
                 class="<?= $input ?> bg-slate-100 text-slate-600 cursor-not-allowed">
        <?php else: ?>
              <select name="asesor_id" required class="<?= $input ?>">
          <option value="">— Selecciona —</option>
          <?php foreach ($vendedores as $v): ?>
            <option value="<?= $v['usuario_id'] ?>" <?= $asesorSel === (int) $v['usuario_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($v['nombre'] . ' ' . $v['apellido']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- ===== Domicilio INE ===== -->
  <section class="bg-white rounded-2xl shadow p-6" data-cp-grupo="ine">
    <h3 class="font-semibold text-slate-800 mb-1">Domicilio de la INE</h3>
    <p class="text-xs text-slate-400 mb-4">Escribe el CP y se completan colonia, municipio y estado.</p>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="<?= $label ?>">CP *</label>
        <input type="text" name="ine_cp" data-campo="cp" required maxlength="5" inputmode="numeric" value="<?= $o('ine_cp') ?>" class="<?= $input ?>">
        <p class="text-xs mt-1 text-slate-400" data-msg></p>
      </div>
      <div>
        <label class="<?= $label ?>">Colonia</label>
        <input type="text" name="ine_colonia" data-campo="colonia" list="colonias_ine" value="<?= $o('ine_colonia') ?>" class="<?= $input ?>">
        <datalist id="colonias_ine"></datalist>
      </div>
      <div>
        <label class="<?= $label ?>">Calle *</label>
        <input type="text" name="ine_calle" required value="<?= $o('ine_calle') ?>" class="<?= $input ?>">
      </div>
      <div>
        <label class="<?= $label ?>">Número</label>
        <input type="text" name="ine_numero" value="<?= $o('ine_numero') ?>" class="<?= $input ?>">
      </div>
      <div>
        <label class="<?= $label ?>">Manzana (MZ)</label>
        <input type="text" name="ine_mz" value="<?= $o('ine_mz') ?>" class="<?= $input ?>">
      </div>
      <div>
        <label class="<?= $label ?>">Lote (LT)</label>
        <input type="text" name="ine_lt" value="<?= $o('ine_lt') ?>" class="<?= $input ?>">
      </div>
      <div>
        <label class="<?= $label ?>">Municipio *</label>
        <input type="text" name="ine_municipio" data-campo="municipio" required value="<?= $o('ine_municipio') ?>" class="<?= $input ?>">
      </div>
      <div>
        <label class="<?= $label ?>">Estado *</label>
        <input type="text" name="ine_estado" data-campo="estado" required value="<?= $o('ine_estado') ?>" class="<?= $input ?>">
      </div>
      <div class="md:col-span-2">
        <label class="<?= $label ?>">OCR de la INE * <span class="text-slate-400 font-normal">(12 o 13 dígitos)</span></label>
        <input type="text" name="ine_ocr" required maxlength="13" inputmode="numeric" value="<?= $o('ine_ocr') ?>" class="<?= $input ?>">
      </div>
    </div>
  </section>

  <!-- ===== SIM ===== -->
  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-4">Tipo de SIM</h3>

    <!-- BAIT: IMEI del equipo -->
    <div id="bloqueImei" class="hidden mb-4 max-w-md">
      <label class="<?= $label ?>">IMEI del equipo * <span class="text-slate-400 font-normal">(13 a 17 dígitos)</span></label>
      <input type="text" name="imei" maxlength="17" inputmode="numeric" autocomplete="off" value="<?= $o('imei') ?>"
             oninput="this.value=this.value.replace(/\D/g,'')" class="<?= $input ?>">
    </div>

    <div class="flex gap-6 mb-4 text-sm">
      <label class="inline-flex items-center gap-2">
        <input type="radio" name="tipo_sim" value="ESIM" <?= $sel('tipo_sim', 'ESIM') ?> onchange="actualizarSim()"> eSIM
      </label>
      <label class="inline-flex items-center gap-2" id="opcionFisica">
        <input type="radio" name="tipo_sim" value="FISICA" <?= $sel('tipo_sim', 'FISICA') ?> onchange="actualizarSim()"> SIM física
      </label>
      <label class="inline-flex items-center gap-2">
        <input type="radio" name="tipo_sim" value="ENTREGA_INMEDIATA" <?= $sel('tipo_sim', 'ENTREGA_INMEDIATA') ?> onchange="actualizarSim()"> Entrega inmediata
      </label>
    </div>

    <div id="bloqueEntregaInmediata" class="hidden">
      <label class="<?= $label ?>">ICC con el que queda el trámite *</label>
      <input type="text" name="icc" maxlength="22" autocomplete="off" value="<?= $o('icc') ?>"
             oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')"
             placeholder="20 caracteres" class="<?= $input ?> uppercase">
    </div>

    <div id="bloqueEsim" class="hidden">
      <label class="<?= $label ?>">Modelo del equipo *</label>
      <input type="text" name="modelo_equipo" value="<?= $o('modelo_equipo') ?>" placeholder="Ej. iPhone 13, Galaxy S23" class="<?= $input ?>">
    </div>

    <!-- BAIT eSIM: ICC y número asignado -->
    <div id="bloqueEsimBait" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="<?= $label ?>">ICC de la eSIM *</label>
        <input type="text" name="icc_esim" maxlength="22" autocomplete="off" value="<?= $o('icc_esim') ?>"
               oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')"
               placeholder="18 a 22 caracteres" class="<?= $input ?> uppercase">
      </div>
      <div>
        <label class="<?= $label ?>">Número asignado * <span class="text-slate-400 font-normal">(10 dígitos)</span></label>
        <input type="tel" name="numero_asignado" maxlength="10" inputmode="numeric" autocomplete="off" value="<?= $o('numero_asignado') ?>"
               oninput="this.value=this.value.replace(/\D/g,'')" class="<?= $input ?>">
      </div>
    </div>

    <div id="bloqueFisica" class="hidden" data-cp-grupo="entrega">
      <p class="<?= $label ?>">Dirección donde se entregará la SIM.</p>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="<?= $label ?>">CP *</label>
          <input type="text" name="entrega_cp" data-campo="cp" maxlength="5" inputmode="numeric" value="<?= $o('entrega_cp') ?>" class="<?= $input ?>">
          <p class="text-xs mt-1 text-slate-400" data-msg></p>
        </div>
        <div>
          <label class="<?= $label ?>">Colonia *</label>
          <input type="text" name="entrega_colonia" data-campo="colonia" list="colonias_entrega" value="<?= $o('entrega_colonia') ?>" class="<?= $input ?>">
          <datalist id="colonias_entrega"></datalist>
        </div>
        <div class="md:col-span-2">
          <label class="<?= $label ?>">Calle *</label>
          <input type="text" name="entrega_calle" value="<?= $o('entrega_calle') ?>" class="<?= $input ?>">
        </div>
        <div class="md:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div>
            <label class="<?= $label ?>">Número</label>
            <input type="text" name="entrega_numero" value="<?= $o('entrega_numero') ?>" class="<?= $input ?>">
          </div>
          <div>
            <label class="<?= $label ?>">Manzana (MZ)</label>
            <input type="text" name="entrega_mz" value="<?= $o('entrega_mz') ?>" class="<?= $input ?>">
          </div>
          <div>
            <label class="<?= $label ?>">Lote (LT)</label>
            <input type="text" name="entrega_lt" value="<?= $o('entrega_lt') ?>" class="<?= $input ?>">
          </div>
          <p class="sm:col-span-3 text-xs text-slate-400 -mt-2">Escribe el número, o la manzana y el lote.</p>
        </div>
        <div>
          <label class="<?= $label ?>">Municipio *</label>
          <input type="text" name="entrega_municipio" data-campo="municipio" value="<?= $o('entrega_municipio') ?>" class="<?= $input ?>">
        </div>
        <div>
          <label class="<?= $label ?>">Estado *</label>
          <input type="text" name="entrega_estado" data-campo="estado" value="<?= $o('entrega_estado') ?>" class="<?= $input ?>">
        </div>
        <div>
          <label class="<?= $label ?>">Entre calle 1</label>
          <input type="text" name="entrega_entre_calle1" value="<?= $o('entrega_entre_calle1') ?>" class="<?= $input ?>">
        </div>
        <div>
          <label class="<?= $label ?>">Entre calle 2</label>
          <input type="text" name="entrega_entre_calle2" value="<?= $o('entrega_entre_calle2') ?>" class="<?= $input ?>">
        </div>
        <div class="md:col-span-2">
          <label class="<?= $label ?>">Referencias adicionales</label>
          <textarea name="entrega_referencias" rows="2" class="<?= $input ?>"><?= $o('entrega_referencias') ?></textarea>
        </div>
      </div>
    </div>
  </section>

  <!-- ===== Trámite y plan ===== -->
  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-4">Tipo de trámite y plan</h3>
    <div class="flex gap-6 mb-4 text-sm">
      <label class="inline-flex items-center gap-2">
        <input type="radio" name="tipo_tramite" value="PORTABILIDAD" <?= $sel('tipo_tramite', 'PORTABILIDAD') ?> onchange="actualizarTramite()"> Portabilidad
      </label>
      <label class="inline-flex items-center gap-2">
        <input type="radio" name="tipo_tramite" value="PREPAGO" <?= $sel('tipo_tramite', 'PREPAGO') ?> onchange="actualizarTramite()"> Prepago
      </label>
    </div>

    <p id="avisoTramite" class="text-sm text-slate-400 mb-3">Selecciona el trámite para ver los planes.</p>

    <div id="listaPlanes" class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
      <?php foreach ($planes as $pl): ?>
        <label class="plan-card hidden cursor-pointer border border-slate-200 rounded-xl p-4 hover:border-indigo-400 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50"
               data-tramite="<?= htmlspecialchars($pl['tipo_tramite']) ?>" data-compania="<?= htmlspecialchars($pl['compania']) ?>">
          <input type="radio" name="plan_id" value="<?= $pl['plan_id'] ?>" class="mr-2"
                 <?= ((string) ($old['plan_id'] ?? '') === (string) $pl['plan_id']) ? 'checked' : '' ?>>
          <span class="font-semibold text-slate-800"><?= htmlspecialchars($pl['nombre']) ?></span>
          <span class="block text-sm text-slate-500 ml-5">
            <?= htmlspecialchars($pl['datos'] ?? 'Datos por confirmar') ?> · $<?= number_format($pl['precio_mensual'], 0) ?>/mes
          </span>
          <span class="block text-xs text-emerald-700 ml-5 mt-0.5">Comisión: $<?= number_format($pl['comision'], 0) ?></span>
        </label>
      <?php endforeach; ?>
    </div>

    <div id="bloquePortabilidad" class="hidden grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="<?= $label ?>">Número a portar *</label>
        <input type="tel" name="numero_a_portar" id="numPortar" maxlength="10" inputmode="numeric" value="<?= $o('numero_a_portar') ?>" class="<?= $input ?>">
        <p id="msgPortar" class="text-xs mt-1 text-red-600"></p>
      </div>
      <div>
        <label class="<?= $label ?>">NIP de portabilidad * <span class="text-slate-400 font-normal">(4 dígitos)</span></label>
        <input type="text" name="nip" maxlength="4" inputmode="numeric" value="<?= $o('nip') ?>" class="<?= $input ?>">
      </div>
    </div>
  </section>

  <!-- ===== INE ===== -->
  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-1">Adjuntar INE</h3>
    <p class="text-xs text-slate-400 mb-4">JPG o PNG, máximo 5 MB cada una. Se guardan de forma privada.</p>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="<?= $label ?>">Frente *</label>
        <input type="file" name="ine_frente" accept="image/jpeg,image/png" required
               class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium hover:file:bg-indigo-100">
      </div>
      <div>
        <label class="<?= $label ?>">Reverso *</label>
        <input type="file" name="ine_reverso" accept="image/jpeg,image/png" required
               class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium hover:file:bg-indigo-100">
      </div>
    </div>
  </section>

  <!-- ===== Comprobante de pago (opcional) ===== -->
  <section class="bg-white rounded-2xl shadow p-6">
    <h3 class="font-semibold text-slate-800 mb-1">Comprobante de pago</h3>
    <p class="text-xs text-slate-400 mb-4">Es opcional ahora: si no lo tienes, guarda la solicitud como pendiente y súbelo después desde “Mis solicitudes”.</p>
    <?php $opcComp = ($old['comprobante_opcion'] ?? 'PENDIENTE') === 'SUBIR' ? 'SUBIR' : 'PENDIENTE'; ?>
    <div class="flex flex-wrap gap-6 mb-4 text-sm">
      <label class="inline-flex items-center gap-2">
        <input type="radio" name="comprobante_opcion" value="SUBIR" <?= $opcComp === 'SUBIR' ? 'checked' : '' ?> onchange="actualizarComprobante()"> Subir comprobante
      </label>
      <label class="inline-flex items-center gap-2">
        <input type="radio" name="comprobante_opcion" value="PENDIENTE" <?= $opcComp === 'PENDIENTE' ? 'checked' : '' ?> onchange="actualizarComprobante()"> Pendiente de comprobante
      </label>
    </div>
    <div id="bloqueComprobante" class="hidden">
      <label class="<?= $label ?>">Imagen del comprobante *</label>
      <input type="file" name="comprobante" accept="image/jpeg,image/png,image/webp"
             class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium hover:file:bg-indigo-100">
      <p class="text-xs text-slate-400 mt-1">JPG, PNG o WEBP, máximo 5 MB.</p>
    </div>
  </section>

  <div class="flex justify-end">
    <button type="submit" id="btnGuardar"
            class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Guardar solicitud" aria-label="Guardar solicitud"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M5 3h11l3 3v13a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z" stroke-linejoin="round"/><path d="M7 3v5h8V3M7 21v-7h10v7" stroke-linejoin="round"/></svg><span>Guardar solicitud</span></button>
  </div>
</form>

<?php if (!empty($resumen)): ?>
<!-- ===================== Modal: solicitud guardada ===================== -->
<div id="modalResumen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
  <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative">
    <div class="flex items-center gap-3 mb-4">
      <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-green-100 text-green-600">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5">
          <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round"></path>
        </svg>
      </span>
      <h3 class="text-xl font-bold text-slate-800">Solicitud guardada</h3>
    </div>
    <dl class="text-sm divide-y divide-slate-100">
      <div class="flex justify-between py-2"><dt class="text-slate-500">ID de solicitud</dt><dd class="font-semibold text-slate-800"><?= htmlspecialchars($resumen['id_solicitud']) ?></dd></div>
      <div class="flex justify-between py-2 gap-4"><dt class="text-slate-500">Cliente</dt><dd class="font-medium text-slate-800 text-right"><?= htmlspecialchars($resumen['cliente']) ?></dd></div>
      <div class="flex justify-between py-2"><dt class="text-slate-500">Fecha de creación</dt><dd class="font-medium text-slate-800"><?= htmlspecialchars($resumen['fecha']) ?></dd></div>
      <div class="flex justify-between py-2"><dt class="text-slate-500">Estado</dt><dd><span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700"><?= htmlspecialchars($resumen['estado']) ?></span></dd></div>
      <div class="flex justify-between py-2"><dt class="text-slate-500">Comprobante</dt><dd class="font-medium text-slate-800"><?= htmlspecialchars($resumen['comprobante']) ?></dd></div>
    </dl>
    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 mt-5">
      <?php if (($_SESSION['rol'] ?? '') === 'VENDEDOR'): ?>
        <a href="<?= url('pospago/misSolicitudes') ?>" class="px-4 py-2.5 text-sm font-medium text-center text-slate-600 hover:text-slate-800">Ver mis solicitudes</a>
      <?php endif; ?>
      <button type="button" onclick="document.getElementById('modalResumen').remove()"
              class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
        Aceptar
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
  var URL_CP = <?= json_encode(url('pospago/cp') . '/') ?>;

  function companiaActual() {
    return (document.querySelector('input[name="compania_original"]:checked') || {}).value || 'MOVISTAR';
  }

  // BAIT: pide IMEI, solo eSIM (ICC + número asignado) o entrega inmediata, y sus propios planes
  function actualizarCompania() {
    var bait = companiaActual() === 'BAIT';
    document.getElementById('bloqueImei').classList.toggle('hidden', !bait);
    document.getElementById('opcionFisica').classList.toggle('hidden', bait);
    var fis = document.querySelector('input[name="tipo_sim"][value="FISICA"]');
    if (bait && fis.checked) fis.checked = false;
    actualizarSim();
    actualizarTramite();
  }

  function actualizarSim() {
    var v = (document.querySelector('input[name="tipo_sim"]:checked') || {}).value;
    var bait = companiaActual() === 'BAIT';
    document.getElementById('bloqueEsim').classList.toggle('hidden', v !== 'ESIM' || bait);
    document.getElementById('bloqueEsimBait').classList.toggle('hidden', v !== 'ESIM' || !bait);
    document.getElementById('bloqueFisica').classList.toggle('hidden', v !== 'FISICA');
    document.getElementById('bloqueEntregaInmediata').classList.toggle('hidden', v !== 'ENTREGA_INMEDIATA');
  }

  function actualizarComprobante() {
    var v = (document.querySelector('input[name="comprobante_opcion"]:checked') || {}).value;
    document.getElementById('bloqueComprobante').classList.toggle('hidden', v !== 'SUBIR');
  }

  function actualizarTramite() {
    var v = (document.querySelector('input[name="tipo_tramite"]:checked') || {}).value;
    document.getElementById('avisoTramite').classList.toggle('hidden', !!v);
    var comp = companiaActual();
    document.querySelectorAll('.plan-card').forEach(function (c) {
      var visible = c.dataset.tramite === v && c.dataset.compania === comp;
      c.classList.toggle('hidden', !visible);
      if (!visible) c.querySelector('input').checked = false;
    });
    document.getElementById('bloquePortabilidad').classList.toggle('hidden', v !== 'PORTABILIDAD');
    validarPortar();
  }

  function validarPortar() {
    var tel = document.getElementById('telContacto').value.trim();
    var por = document.getElementById('numPortar').value.trim();
    var msg = document.getElementById('msgPortar');
    msg.textContent = (tel && por && tel === por)
      ? 'El número de contacto no puede ser el mismo que el número a portar.' : '';
  }
  document.getElementById('telContacto').addEventListener('input', validarPortar);
  document.getElementById('numPortar').addEventListener('input', validarPortar);

  // Solo dígitos en campos numéricos
  ['telContacto', 'numPortar'].forEach(function (id) {
    document.getElementById(id).addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); });
  });
  document.querySelector('input[name="ine_ocr"]').addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); });
  document.querySelector('input[name="nip"]').addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); });

  // Autocompletar con Postali (vía el servidor)
  document.querySelectorAll('[data-cp-grupo]').forEach(function (grupo) {
    var cp = grupo.querySelector('[data-campo="cp"]');
    var msg = grupo.querySelector('[data-msg]');
    var col = grupo.querySelector('[data-campo="colonia"]');
    var mun = grupo.querySelector('[data-campo="municipio"]');
    var est = grupo.querySelector('[data-campo="estado"]');
    var lista = grupo.querySelector('datalist');
    var ultimo = '';

    cp.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '');
      if (this.value.length !== 5 || this.value === ultimo) return;
      ultimo = this.value;
      msg.textContent = 'Buscando…';
      fetch(URL_CP + this.value, { credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (!res.ok) { msg.textContent = 'CP no encontrado: captura los datos manualmente.'; return; }
          mun.value = res.j.municipio || mun.value;
          est.value = res.j.estado || est.value;
          lista.innerHTML = '';
          (res.j.colonias || []).forEach(function (n) {
            var op = document.createElement('option'); op.value = n; lista.appendChild(op);
          });
          if (res.j.colonias && res.j.colonias.length === 1) col.value = res.j.colonias[0];
          else if (res.j.colonias && res.j.colonias.length > 1) col.focus();
          msg.textContent = 'Datos completados. Puedes corregirlos si hace falta.';
        })
        .catch(function () { msg.textContent = 'No se pudo consultar el CP: captura manualmente.'; });
    });
  });


  // =========================================================
  // Validación dinámica en el navegador (el servidor valida de nuevo)
  // =========================================================
  var form = document.getElementById('formPospago');
  var RE_CURP  = /^[A-Z]{4}\d{6}[HM][A-Z]{2}[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/;
  var RE_GMAIL = /^[a-z0-9._%+\-]+@gmail\.com$/i;

  function campo(n) { return form.querySelector('[name="' + n + '"]'); }

  // Muestra/oculta el mensaje debajo del campo y colorea el borde
  function marcar(input, ok, msg) {
    var p = input.parentNode.querySelector('.msg-dinamico');
    if (!p) {
      p = document.createElement('p');
      p.className = 'msg-dinamico text-xs mt-1';
      input.parentNode.appendChild(p);
    }
    input.classList.remove('border-red-500', 'border-green-500', 'border-slate-300');
    if (ok === null) { input.classList.add('border-slate-300'); p.textContent = ''; return true; }
    input.classList.add(ok ? 'border-green-500' : 'border-red-500');
    p.className = 'msg-dinamico text-xs mt-1 ' + (ok ? 'text-green-600' : 'text-red-600');
    p.textContent = ok ? (msg || '') : msg;
    return ok;
  }

  var reglas = {
    nombre_completo: function (v) { return v.trim().length >= 5 ? [true, ''] : [false, 'Escribe el nombre completo.']; },
    estado_nacimiento: function (v) { return v.trim() ? [true, ''] : [false, 'Indica el estado de nacimiento.']; },
    fecha_nacimiento: function (v) {
      if (!v) return [false, 'Indica la fecha de nacimiento.'];
      return (v >= '1900-01-01' && v <= new Date().toISOString().slice(0, 10)) ? [true, ''] : [false, 'La fecha de nacimiento no es válida.'];
    },
    curp: function (v) {
      v = v.toUpperCase();
      if (v.length !== 18) return [false, 'La CURP debe tener 18 caracteres (' + v.length + '/18).'];
      return RE_CURP.test(v) ? [true, 'CURP válida'] : [false, 'La CURP no tiene un formato válido.'];
    },
    correo: function (v) { return RE_GMAIL.test(v.trim()) ? [true, ''] : [false, 'Debe ser un correo @gmail.com.']; },
    telefono_contacto: function (v) { return /^\d{10}$/.test(v) ? [true, ''] : [false, 'Deben ser 10 dígitos.']; },
    ine_cp: function (v) { return /^\d{5}$/.test(v) ? [true, ''] : [false, 'El CP debe tener 5 dígitos.']; },
    ine_ocr: function (v) { return /^\d{12,13}$/.test(v) ? [true, ''] : [false, 'El OCR debe tener 12 o 13 dígitos (' + v.length + ').']; },
    ine_calle: function (v) { return v.trim() ? [true, ''] : [false, 'Escribe la calle.']; },
    ine_municipio: function (v) { return v.trim() ? [true, ''] : [false, 'Escribe el municipio.']; },
    ine_estado: function (v) { return v.trim() ? [true, ''] : [false, 'Escribe el estado.']; },
    asesor_id: function (v) { return v ? [true, ''] : [false, 'Selecciona el asesor.']; }
  };

  function validarCampo(nombre) {
    var el = campo(nombre);
    if (!el || !reglas[nombre]) return true;
    var r = reglas[nombre](el.value);
    return marcar(el, r[0], r[1]);
  }

  Object.keys(reglas).forEach(function (n) {
    var el = campo(n);
    if (!el) return;
    el.addEventListener('blur', function () { validarCampo(n); });
    el.addEventListener('input', function () {
      // al escribir solo re-validamos si ya se había marcado error (o la CURP, que tiene contador)
      if (el.classList.contains('border-red-500') || n === 'curp') validarCampo(n);
    });
  });

  // Bloques condicionales: validación solo de lo que está visible
  function validarCondicionales() {
    var ok = true;
    var sim = (document.querySelector('input[name="tipo_sim"]:checked') || {}).value;
    var mod = (document.querySelector('input[name="tipo_tramite"]:checked') || {}).value;

    function req(n, msg, test) {
      var el = campo(n); if (!el) return;
      var bien = test ? test(el.value) : el.value.trim() !== '';
      ok = marcar(el, bien, bien ? '' : msg) && ok;
    }

    if (!sim) { alert_inline('Selecciona el tipo de SIM.'); ok = false; }
    var bait = companiaActual() === 'BAIT';
    if (bait) {
      req('imei', 'El IMEI debe tener de 13 a 17 dígitos.', function (v) { return /^\d{13,17}$/.test(v); });
    }
    if (sim === 'ESIM' && !bait) req('modelo_equipo', 'Indica el modelo del equipo.');
    if (sim === 'ESIM' && bait) {
      req('icc_esim', 'El ICC debe tener de 18 a 22 caracteres (letras y números).', function (v) { return /^[0-9A-Z]{18,22}$/.test(v.trim().toUpperCase()); });
      req('numero_asignado', 'Deben ser 10 dígitos.', function (v) { return /^\d{10}$/.test(v); });
    }
    if (sim === 'ENTREGA_INMEDIATA' && bait) {
      req('icc', 'En BAIT el ICC debe tener exactamente 20 caracteres (letras y números).', function (v) { return /^[0-9A-Z]{20}$/.test(v.trim().toUpperCase()); });
    } else if (sim === 'ENTREGA_INMEDIATA') {
      req('icc', 'El ICC debe tener de 18 a 22 caracteres (letras y números).', function (v) { return /^[0-9A-Z]{18,22}$/.test(v.trim().toUpperCase()); });
    }
    if (sim === 'FISICA') {
      req('entrega_cp', 'El CP debe tener 5 dígitos.', function (v) { return /^\d{5}$/.test(v); });
      ['entrega_calle', 'entrega_colonia', 'entrega_municipio', 'entrega_estado'].forEach(function (n) {
        req(n, 'Campo obligatorio.');
      });
      var e1 = campo('entrega_numero'), e2 = campo('entrega_mz'), e3 = campo('entrega_lt');
      var algunoE = e1.value.trim() || e2.value.trim() || e3.value.trim();
      marcar(e1, algunoE ? null : false, algunoE ? '' : 'Escribe número, MZ o LT.');
      if (!algunoE) ok = false;
    }

    if (!mod) { alert_inline('Selecciona el tipo de trámite (portabilidad o prepago).'); ok = false; }
    if (mod && !document.querySelector('input[name="plan_id"]:checked')) {
      alert_inline('Selecciona un plan.'); ok = false;
    }
    if (mod === 'PORTABILIDAD') {
      var tel = campo('telefono_contacto').value, por = campo('numero_a_portar').value;
      req('numero_a_portar', 'Deben ser 10 dígitos.', function (v) { return /^\d{10}$/.test(v); });
      if (/^\d{10}$/.test(por) && por === tel) {
        marcar(campo('numero_a_portar'), false, 'No puede ser igual al número de contacto.'); ok = false;
      }
      req('nip', 'El NIP debe tener 4 dígitos.', function (v) { return /^\d{4}$/.test(v); });
    }

    // Comprobante: solo si eligió subirlo ahora
    var oc = (document.querySelector('input[name="comprobante_opcion"]:checked') || {}).value;
    if (oc === 'SUBIR') {
      var fc = campo('comprobante');
      if (!fc.files.length) { marcar(fc, false, 'Adjunta la imagen del comprobante o elige “Pendiente”.'); ok = false; }
    }

    // Número / MZ / LT: al menos uno
    var n1 = campo('ine_numero'), n2 = campo('ine_mz'), n3 = campo('ine_lt');
    var alguno = n1.value.trim() || n2.value.trim() || n3.value.trim();
    marcar(n1, alguno ? null : false, alguno ? '' : 'Escribe número, MZ o LT.');
    if (!alguno) ok = false;

    return ok;
  }

  // Aviso general (para radios) en la parte superior del formulario
  var avisoGeneral = document.createElement('div');
  avisoGeneral.className = 'hidden mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2';
  form.insertBefore(avisoGeneral, form.firstChild);
  var avisos = [];
  function alert_inline(m) { avisos.push(m); }

  // Vista previa y validación de archivos (INE y comprobante)
  ['ine_frente', 'ine_reverso', 'comprobante'].forEach(function (n) {
    var el = campo(n);
    var img = document.createElement('img');
    img.className = 'hidden mt-2 max-h-40 rounded-lg border border-slate-200';
    el.parentNode.appendChild(img);

    el.addEventListener('change', function () {
      var f = el.files[0];
      img.classList.add('hidden');
      if (!f) { marcar(el, false, 'Adjunta la imagen.'); return; }
      var tiposOk = n === 'comprobante' ? ['image/jpeg', 'image/png', 'image/webp'] : ['image/jpeg', 'image/png'];
      if (tiposOk.indexOf(f.type) === -1) {
        el.value = ''; marcar(el, false, n === 'comprobante' ? 'Solo JPG, PNG o WEBP.' : 'Solo JPG o PNG.'); return;
      }
      if (f.size > 5 * 1024 * 1024) {
        el.value = ''; marcar(el, false, 'Pesa más de 5 MB.'); return;
      }
      marcar(el, true, f.name + ' (' + Math.round(f.size / 1024) + ' KB)');
      img.src = URL.createObjectURL(f);
      img.classList.remove('hidden');
    });
  });

  // Envío: validar todo, llevar al primer error y evitar doble clic mientras se sube a Cloudinary
  form.addEventListener('submit', function (e) {
    avisos = [];
    var ok = true;
    Object.keys(reglas).forEach(function (n) { if (!validarCampo(n)) ok = false; });
    ['ine_frente', 'ine_reverso'].forEach(function (n) {
      var el = campo(n);
      if (!el.files.length) { marcar(el, false, 'Adjunta la imagen.'); ok = false; }
    });
    if (!validarCondicionales()) ok = false;

    if (avisos.length) {
      avisoGeneral.textContent = avisos.join(' ');
      avisoGeneral.classList.remove('hidden');
    } else {
      avisoGeneral.classList.add('hidden');
    }

    if (!ok) {
      e.preventDefault();
      var primero = form.querySelector('.border-red-500') || avisoGeneral;
      primero.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }

    var btn = document.getElementById('btnGuardar');
    btn.disabled = true;
    btn.classList.add('opacity-60', 'cursor-not-allowed');
    btn.textContent = 'Guardando… (subiendo archivos)';
  });

  // El campo de asesor de solo lectura no entra en las reglas
  actualizarCompania();
  actualizarComprobante();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
