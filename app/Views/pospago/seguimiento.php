<?php require __DIR__ . '/../layout/header.php'; ?>
<?php
  /**
   * Seguimiento del primer pago.
   *   VENDEDOR: sus solicitudes; envía el recordatorio por WhatsApp y adjunta la captura.
   *   ADMIN   : las de todos los vendedores, solo consulta (filtros por vendedor y confirmación).
   * Recibe: $esAdmin, $tab, $buscar, $asesorSel, $confirmacion, $vendedores, $filas, $conteos, $pg,
   *         $diasSeguimiento, $flash
   */
  $pestanas = ['pendientes' => 'Pendientes', 'completados' => 'Completados'];
  $qsAsesor = ($esAdmin && $asesorSel > 0) ? '&asesor=' . (int) $asesorSel : '';

  // Enlace de WhatsApp al número asignado (México: 52 + 10 dígitos) con el recordatorio ya escrito
  $enlaceWhatsapp = function (array $r) {
      $num = preg_replace('/\D/', '', (string) $r['numero_asignado']);
      if (strlen($num) === 10) {
          $num = '52' . $num;
      }
      $nombre = mb_convert_case(preg_replace('/\s+/', ' ', trim((string) $r['nombre_completo'])), MB_CASE_TITLE, 'UTF-8');
      $texto = 'Hola' . ($nombre !== '' ? ' ' . $nombre : '') . ', te saluda '
             . mb_convert_case(trim((string) $r['asesor_nombre']), MB_CASE_TITLE, 'UTF-8') . '. '
             . 'Te recordamos que ya se acerca la fecha de tu primer pago de tu plan '
             . trim((string) $r['plan_nombre']) . ' con la línea ' . $r['numero_asignado'] . '. '
             . 'Cualquier duda con gusto te apoyamos.';
      return 'https://wa.me/' . $num . '?text=' . rawurlencode($texto);
  };
  $fechaHora = function ($v) { return !empty($v) ? htmlspecialchars(date('d/m/Y H:i', strtotime($v))) : '—'; };

  $columnas = $tab === 'pendientes'
      ? ($esAdmin ? 9 : 8)
      : ($esAdmin ? 9 : 7);
?>

<div class="flex items-start justify-between mb-6 gap-4 flex-wrap">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Pospago · Seguimiento de pagos</h2>
      <!-- <p class="text-sm text-slate-500 mt-1 max-w-2xl">
        <?php if ($esAdmin): ?>
          Seguimientos de todos los vendedores: a partir de <?= (int) $diasSeguimiento ?> días de la fecha de creación, el vendedor
          confirma el aviso, recuerda al cliente su primer pago por WhatsApp y adjunta la captura de la conversación.
        <?php else: ?>
          A partir de <?= (int) $diasSeguimiento ?> días de la fecha de creación, recuérdale al cliente por WhatsApp que se acerca su
          primer pago y adjunta la captura de la conversación como evidencia.
        <?php endif; ?>
      </p> -->
  </div>
</div>

<div class="flex flex-wrap gap-2 mb-4">
  <?php foreach ($pestanas as $k => $et):
      $activa = $tab === $k;
      $n = (int) ($conteos[$k] ?? 0);
      $cls = $activa ? 'bg-slate-800 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100';
      $cnt = ($k === 'pendientes' && $n > 0 && !$activa) ? 'bg-amber-100 text-amber-700' : ($activa ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600');
  ?>
    <a href="<?= url('pospago/seguimiento') ?>&tab=<?= $k ?><?= $qsAsesor ?>" class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $cls ?>">
      <?= $et ?> <span class="ml-1 px-2 py-0.5 rounded-full text-xs <?= $cnt ?>"><?= $n ?></span>
    </a>
  <?php endforeach; ?>
</div>

<?php if (!empty($flash)): ?>
  <div class="mb-4 rounded-lg text-sm px-4 py-2 border <?= $flash['tipo'] === 'ok' ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700' ?>">
    <?= htmlspecialchars($flash['msg']) ?>
  </div>
<?php endif; ?>

<form method="GET" action="<?= url('pospago/seguimiento') ?>" class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 mb-4"
      data-sin-carga data-busqueda-vivo="resultadosSeguimiento">
  <input type="hidden" name="url" value="pospago/seguimiento">
  <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
  <div class="relative w-full sm:max-w-md">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3" stroke-linecap="round"/></svg>
    <input type="text" name="buscar" autocomplete="off" value="<?= htmlspecialchars($buscar) ?>"
           placeholder="<?= $esAdmin ? 'Cliente, vendedor, número asignado o folio' : 'Cliente, número asignado o folio' ?>"
           class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-9 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <a href="<?= url('pospago/seguimiento') ?>&tab=<?= htmlspecialchars($tab) ?><?= $qsAsesor ?>" data-vivo-limpiar
       class="<?= $buscar === '' ? 'hidden ' : '' ?>absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-lg leading-none px-1"
       title="Limpiar búsqueda" aria-label="Limpiar búsqueda">&times;</a>
  </div>
  <?php if ($esAdmin): ?>
    <select name="asesor" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
      <option value="">Todos los vendedores</option>
      <?php foreach ($vendedores as $v): ?>
        <option value="<?= (int) $v['usuario_id'] ?>" <?= (int) $asesorSel === (int) $v['usuario_id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($v['nombre'] . ' ' . $v['apellido']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <?php if ($tab === 'pendientes'): ?>
      <select name="confirmacion" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <option value="">Todos</option>
        <option value="sin_confirmar" <?= $confirmacion === 'sin_confirmar' ? 'selected' : '' ?>>Sin confirmar</option>
        <option value="confirmado" <?= $confirmacion === 'confirmado' ? 'selected' : '' ?>>Sin evidencia</option>
      </select>
    <?php endif; ?>
  <?php endif; ?>
</form>

<div id="resultadosSeguimiento">
<div class="bg-white rounded-2xl shadow overflow-x-auto">
  <table class="min-w-full text-sm whitespace-nowrap">
    <thead class="bg-slate-800 text-slate-200 text-left">
      <tr>
        <th class="px-4 py-3">Folio</th>
        <th class="px-4 py-3">Número asignado</th>
        <th class="px-4 py-3">Compañía</th>
        <th class="px-4 py-3">Cliente</th>
        <?php if ($esAdmin): ?><th class="px-4 py-3">Vendedor</th><?php endif; ?>
        <th class="px-4 py-3">Fecha de creación</th>
        <?php if ($tab === 'pendientes'): ?>
          <th class="px-4 py-3">Días</th>
          <?php if ($esAdmin): ?>
            <th class="px-4 py-3">Confirmación</th>
            <th class="px-4 py-3"></th>
          <?php else: ?>
            <th class="px-4 py-3">1. Recordatorio</th>
            <th class="px-4 py-3">2. Evidencia</th>
          <?php endif; ?>
        <?php else: ?>
          <?php if ($esAdmin): ?><th class="px-4 py-3">Confirmación</th><?php endif; ?>
          <th class="px-4 py-3">Evidencia cargada</th>
          <th class="px-4 py-3">Captura</th>
        <?php endif; ?>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($filas as $r): ?>
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-3 font-medium text-slate-800">
            <a href="<?= url('pospago/detalle/' . (int) $r['id']) ?>" class="hover:text-indigo-600"><?= sprintf('POS-%06d', $r['id']) ?></a>
          </td>
          <td class="px-4 py-3 font-mono text-slate-700"><?= htmlspecialchars($r['numero_asignado']) ?></td>
          <td class="px-4 py-3"><?= badgeCompania($r['compania_original'] ?? null) ?></td>
          <td class="px-4 py-3 text-slate-700"><?= htmlspecialchars($r['nombre_completo']) ?></td>
          <?php if ($esAdmin): ?><td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['asesor_nombre']) ?></td><?php endif; ?>
          <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars(date('d/m/Y', strtotime($r['fecha_creacion']))) ?></td>

          <?php if ($tab === 'pendientes'): ?>
            <td class="px-4 py-3">
              <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold <?= (int) $r['dias'] >= 28 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' ?>"><?= (int) $r['dias'] ?> días</span>
            </td>

            <?php if ($esAdmin): ?>
              <td class="px-4 py-3">
                <?php if (!empty($r['fecha_confirmacion_seguimiento'])): ?>
                  <span class="text-slate-600"><?= $fechaHora($r['fecha_confirmacion_seguimiento']) ?></span>
                  <span class="block text-xs text-amber-600">Falta evidencia</span>
                <?php else: ?>
                  <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Sin confirmar</span>
                <?php endif; ?>
              </td>
              <td class="px-4 py-3">
                <a href="<?= url('pospago/detalle/' . (int) $r['id']) ?>"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-800 text-xs font-medium px-3 py-1.5 transition">Ver detalle</a>
              </td>
            <?php else: ?>
              <td class="px-4 py-3">
                <a href="<?= htmlspecialchars($enlaceWhatsapp($r)) ?>" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 rounded-lg bg-green-600 hover:bg-green-700 text-white text-xs font-medium px-3 py-1.5 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4" aria-hidden="true"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18.2a8.2 8.2 0 01-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1112 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.3-.4.8-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 00-.7.3 3 3 0 00-.9 2.2 5.2 5.2 0 001.1 2.8 11.9 11.9 0 004.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.8-1.2.2-.6.2-1.1.1-1.2l-.4-.3z"/></svg>
                  <span>Enviar WhatsApp</span>
                </a>
              </td>
              <td class="px-4 py-3">
                <form method="POST" action="<?= url('pospago/subirSeguimiento/' . (int) $r['id']) ?>" enctype="multipart/form-data">
                  <input type="hidden" name="volver_q" value="<?= htmlspecialchars($buscar) ?>">
                  <label class="inline-flex items-center gap-2 cursor-pointer rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-medium px-3 py-1.5 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 15V3m0 0l-4 4m4-4l4 4" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Adjuntar captura</span>
                    <input type="file" name="captura" accept="image/jpeg,image/png,image/webp" class="sr-only" onchange="subirEvidencia(this)">
                  </label>
                </form>
              </td>
            <?php endif; ?>

          <?php else: ?>
            <?php if ($esAdmin): ?><td class="px-4 py-3 text-slate-500"><?= $fechaHora($r['fecha_confirmacion_seguimiento']) ?></td><?php endif; ?>
            <td class="px-4 py-3 text-slate-500"><?= $fechaHora($r['seguimiento_fecha']) ?></td>
            <td class="px-4 py-3">
              <a href="<?= url('pospago/evidenciaSeguimiento/' . (int) $r['id']) ?>" target="_blank" rel="noopener"
                 data-visor-imagen data-visor-titulo="Captura de WhatsApp · <?= sprintf('POS-%06d', $r['id']) ?> · <?= htmlspecialchars($r['nombre_completo']) ?>"
                 class="inline-flex items-center gap-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-800 text-xs font-medium px-3 py-1.5 transition">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" stroke-linejoin="round"/><circle cx="12" cy="12" r="3"/></svg>
                <span>Ver captura</span>
              </a>
            </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($filas)): ?>
        <tr><td colspan="<?= $columnas ?>" class="px-4 py-6 text-center text-slate-400">
          <?php if ($buscar !== '' || $asesorSel > 0 || $confirmacion !== ''): ?>Sin resultados con esos filtros.
          <?php elseif ($tab === 'pendientes'): ?><?= $esAdmin ? 'No hay seguimientos pendientes.' : 'No tienes seguimientos pendientes.' ?>
          <?php else: ?><?= $esAdmin ? 'Aún no hay seguimientos completados.' : 'Aún no has completado seguimientos.' ?><?php endif; ?>
        </td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../layout/_paginacion.php'; ?>
</div>

<?php require __DIR__ . '/../layout/_visor_imagen.php'; ?>

<?php if (!$esAdmin): ?>
<script>
  // Al elegir la imagen se valida y se sube en seguida
  function subirEvidencia(input) {
    var f = input.files && input.files[0];
    if (!f) return;
    if (!/^image\/(jpeg|png|webp)$/.test(f.type) || f.size > 5 * 1024 * 1024) {
      alert('La captura debe ser JPG, PNG o WEBP de máximo 5 MB.');
      input.value = '';
      return;
    }
    if (window.cargandoMostrar) window.cargandoMostrar();
    input.form.submit();
  }
</script>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
