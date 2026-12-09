<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="flex items-center justify-between mb-6 gap-4 flex-wrap">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Pospago · Gestión de vinculación</h2>
  </div>
</div>

<?php if (!empty($exito)): ?>
  <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3"><?= htmlspecialchars($exito) ?></div>
<?php endif; ?>
<?php if (!empty($errores)): ?>
  <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">
    <?php foreach ($errores as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
  </div>
<?php endif; ?>

<?php
$tabs = [
  'pendientes'  => ['Pendientes', (int) $contPendientes],
  'no_vinculado' => ['No vinculado', (int) $contNoVinculado],
  'vinculado'    => ['Vinculado', (int) $contVinculado],
  'cargar'      => ['Cargar archivo', null],
];
if (!empty($soloPendientes)) {
  $tabs = ['pendientes' => $tabs['pendientes']];   // ENCARGADO_01: solo consulta las pendientes
}
?>
<div class="flex flex-wrap gap-2 mb-5 border-b border-slate-200 pb-3">
  <?php foreach ($tabs as $k => $t): $act = ($k === $tab); ?>
    <a href="<?= url('vinculacion/index') ?>&tab=<?= $k ?>"
      class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $act ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100' ?>">
      <?= htmlspecialchars($t[0]) ?>
      <?php if ($t[1] !== null): ?>
        <span class="ml-1 inline-block px-2 py-0.5 rounded-full text-xs <?= $act ? 'bg-white/20' : 'bg-slate-100 text-slate-600' ?>"><?= $t[1] ?></span>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($tab !== 'cargar'): ?>
  <?php
  $esGest = ($tab !== 'pendientes');
  $qs = '&tab=' . $tab . '&buscar=' . urlencode($buscar);
  $textoTab = [
    'pendientes'   => ['pendiente(s) de vinculación', 'No hay trámites pendientes de vinculación.'],
    'no_vinculado' => ['Sin vinculación', 'No hay trámites pendientes.'],
    'vinculado'    => ['Vinculados', 'Aún no hay trámites vinculados.'],
  ][$tab];
  ?>

  <?php if (empty($soloPendientes)): ?>
  <!-- Consulta de vinculación por API -->
  <section class="bg-white rounded-2xl shadow mb-5 overflow-hidden" id="panelApi">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 px-5 py-4">
      <div>
        <h3 class="font-semibold text-slate-800">Consultar vinculación</h3>
      </div>
      <?php if (!empty($apiConfigurada)): ?>
        <button type="button" id="btnConsultarApi"
          class="shrink-0 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true">
            <path d="M4 4v6h6M20 20v-6h-6" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M20 10a8 8 0 00-14.9-3M4 14a8 8 0 0014.9 3" stroke-linecap="round" />
          </svg>
          <span>Consultar vinculación</span>
        </button>
      <?php else: ?>
        <p class="shrink-0 text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">La API aún no está configurada<?= !empty($esAdmin) ? ' (app/config.php → VINCULACION_API: API key y consumerName)' : '; avisa al administrador' ?>.</p>
      <?php endif; ?>
    </div>

    <div id="progresoApi" class="hidden border-t border-slate-100 px-5 py-4">
      <div class="flex items-center justify-between text-sm mb-2">
        <span id="progresoTxt" class="text-slate-600">Preparando…</span>
        <button type="button" id="btnDetenerApi" class="text-slate-500 hover:text-red-600 text-xs font-medium">Detener</button>
      </div>
      <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
        <div id="progresoBarra" class="h-full bg-indigo-500 transition-all" style="width:0%"></div>
      </div>
      <dl class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
        <div class="rounded-lg bg-green-50 px-3 py-2">
          <dt class="text-xs text-green-700">Vinculados</dt>
          <dd id="cVinc" class="font-semibold text-green-700">0</dd>
        </div>
        <div class="rounded-lg bg-red-50 px-3 py-2">
          <dt class="text-xs text-red-700">No vinculados</dt>
          <dd id="cNoVinc" class="font-semibold text-red-700">0</dd>
        </div>
        <div class="rounded-lg bg-slate-50 px-3 py-2">
          <dt class="text-xs text-slate-500">Sin cambio</dt>
          <dd id="cSin" class="font-semibold text-slate-700">0</dd>
        </div>
        <div class="rounded-lg bg-amber-50 px-3 py-2">
          <dt class="text-xs text-amber-700">Con error</dt>
          <dd id="cErr" class="font-semibold text-amber-700">0</dd>
        </div>
      </dl>
      <ul id="erroresApi" class="mt-3 max-h-40 overflow-y-auto text-xs text-amber-800 space-y-1"></ul>
    </div>

  </section>
  <?php endif; ?>
  <form id="formFiltros" method="GET" action="<?= url('vinculacion/index') ?>" class="mb-3">
    <input type="hidden" name="url" value="vinculacion/index">
    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
    <input type="text" name="buscar" autocomplete="off" value="<?= htmlspecialchars($buscar) ?>"
      placeholder="Cliente, línea, orden o ID"
      class="w-full sm:w-72 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
  </form>

  <div id="resultados" class="transition-opacity">
    <p class="text-sm text-slate-500 mb-2"><?= (int) $total ?> trámite(s) <?= htmlspecialchars($textoTab[0]) ?>.</p>
    <div class="bg-white rounded-2xl shadow overflow-x-auto">
      <table class="min-w-full text-sm whitespace-nowrap">
        <thead class="bg-slate-800 text-slate-200 text-left">
          <tr>
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">Número asignado</th>
            <th class="px-4 py-3">Compañía</th>
            <th class="px-4 py-3">Cliente</th>
            <th class="px-4 py-3">Asesor</th>
            <th class="px-4 py-3">Plan</th>
            <th class="px-4 py-3">Orden</th>
            <?php if ($esGest): ?>
              <th class="px-4 py-3">Vinculación</th>
              <th class="px-4 py-3">Gestionó</th>
              <th class="px-4 py-3">Fecha</th>
            <?php endif; ?>
            <th class="px-4 py-3"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($filas as $r): ?>
            <tr class="hover:bg-slate-50">
              <td class="px-4 py-3 font-medium text-slate-800"><?= sprintf('POS-%06d', $r['id']) ?></td>
              <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['numero_asignado'] ?? '—') ?></td>
              <td class="px-4 py-3"><?= badgeCompania($r['compania_original'] ?? null) ?></td>
              <td class="px-4 py-3 text-slate-700"><?= htmlspecialchars($r['nombre_completo']) ?></td>
              <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['asesor_nombre']) ?></td>
              <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['plan_nombre']) ?></td>
              <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['numero_orden'] ?? '—') ?></td>
              <?php if ($esGest): ?>
                <?php $vinc = $r['gestion_vinculacion'] === 'VINCULADO'; ?>
                <td class="px-4 py-3"><span class="inline-block px-2 py-1 rounded-full text-xs font-semibold <?= $vinc ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>"><?= $vinc ? 'VINCULADO' : 'NO VINCULADO' ?></span></td>
                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['gestion_usuario_vinculacion'] ?: '—') ?></td>
                <td class="px-4 py-3 text-slate-500"><?= !empty($r['gestion_fecha_vinculacion']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($r['gestion_fecha_vinculacion']))) : '—' ?></td>
              <?php endif; ?>
              <td class="px-4 py-3">
                <div class="flex items-center gap-2">
                <?php if (($r['compania_original'] ?? '') === 'BAIT' && empty($soloPendientes)): ?>
                  <select data-vinc-manual="<?= (int) $r['id'] ?>" data-folio="<?= sprintf('POS-%06d', $r['id']) ?>" title="BAIT: vinculación manual"
                    class="rounded-lg border border-orange-300 bg-orange-50 px-2 py-1.5 text-xs font-medium text-orange-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="" selected disabled>Estatus</option>
                    <option value="VINCULADO" <?= $r['gestion_vinculacion'] === 'VINCULADO' ? 'disabled' : '' ?>>VINCULADO</option>
                    <option value="NO VINCULADO" <?= $r['gestion_vinculacion'] === 'NO VINCULADO' ? 'disabled' : '' ?>>NO VINCULADO</option>
                  </select>
                <?php endif; ?>
                <a class="text-indigo-600 hover:underline inline-flex items-center justify-center p-2.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-800" href="<?= url('pospago/detalle/' . (int) $r['id']) ?>" title="Ver detalle" aria-label="Ver detalle"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" stroke-linejoin="round" />
                    <circle cx="12" cy="12" r="3" />
                  </svg><span>Ver detalle</span></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($filas)): ?>
            <tr>
              <td colspan="<?= $esGest ? 12 : 9 ?>" class="px-4 py-6 text-center text-slate-400"><?= htmlspecialchars($textoTab[1]) ?></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($paginas > 1): ?>
      <div class="flex items-center justify-between mt-4 text-sm">
        <span class="text-slate-500">Página <?= $pagina ?> de <?= $paginas ?></span>
        <div class="flex gap-2">
          <?php $base = url('vinculacion/index') . $qs; ?>
          <?php if ($pagina > 1): ?>
            <a href="<?= $base ?>&pagina=<?= $pagina - 1 ?>" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100">← Anterior</a>
          <?php endif; ?>
          <?php if ($pagina < $paginas): ?>
            <a href="<?= $base ?>&pagina=<?= $pagina + 1 ?>" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100">Siguiente →</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <script>
    (function() {
      var form = document.getElementById('formFiltros');
      var caja = document.getElementById('resultados');
      var temporizador = null,
        secuencia = 0;

      function buscar() {
        var n = ++secuencia;
        var destino = location.pathname + '?' + new URLSearchParams(new FormData(form)).toString();
        caja.style.opacity = '0.5';
        fetch(destino, {
            credentials: 'same-origin'
          })
          .then(function(r) {
            return r.text();
          })
          .then(function(html) {
            if (n !== secuencia) return;
            var doc = new DOMParser().parseFromString(html, 'text/html');
            var nueva = doc.getElementById('resultados');
            if (!nueva) {
              location.href = destino;
              return;
            }
            caja.innerHTML = nueva.innerHTML;
            history.replaceState(null, '', destino);
            caja.style.opacity = '';
          })
          .catch(function() {
            if (n === secuencia) caja.style.opacity = '';
          });
      }
      form.addEventListener('input', function(e) {
        if (e.target.name === 'buscar') {
          clearTimeout(temporizador);
          temporizador = setTimeout(buscar, 300);
        }
      });
      form.addEventListener('submit', function(e) {
        e.preventDefault();
        clearTimeout(temporizador);
        buscar();
      });
    })();

    // ----- Consultar vinculación (API): recorre los trámites uno por uno -----
    (function() {
      var btn = document.getElementById('btnConsultarApi');
      if (!btn) return;
      var urlLista = <?= json_encode(url('vinculacion/porConsultar')) ?>;
      var urlUno = <?= json_encode(url('vinculacion/consultarApi')) ?>;
      var $ = function(id) {
        return document.getElementById(id);
      };
      var detener = false;

      function pedirJson(url, opciones) {
        return fetch(url, Object.assign({
          credentials: 'same-origin'
        }, opciones || {})).then(function(r) {
          return r.text().then(function(t) {
            try {
              return JSON.parse(t);
            } catch (e) {
              throw new Error('La sesión expiró o el servidor no respondió JSON. Recarga la página.');
            }
          });
        });
      }

      function agregarError(txt) {
        var li = document.createElement('li');
        li.textContent = txt;
        $('erroresApi').appendChild(li);
      }

      $('btnDetenerApi').addEventListener('click', function() {
        detener = true;
        this.textContent = 'Deteniendo…';
      });

      btn.addEventListener('click', function() {
        var msg = 'Se consultará en la API cada trámite pendiente y NO VINCULADO, y se guardará el resultado. ¿Continuar?';
        if (window.pedirConfirmacion) {
          window.pedirConfirmacion(msg, iniciar);
        } else if (confirm(msg)) {
          iniciar();
        }
      });

      function iniciar() {
        detener = false;
        btn.disabled = true;
        $('progresoApi').classList.remove('hidden');
        $('erroresApi').innerHTML = '';
        ['cVinc', 'cNoVinc', 'cSin', 'cErr'].forEach(function(k) {
          $(k).textContent = '0';
        });
        $('btnDetenerApi').textContent = 'Detener';
        $('progresoTxt').textContent = 'Obteniendo trámites…';

        pedirJson(urlLista).then(function(d) {
          if (!d.ok) throw new Error(d.error || 'No se pudo obtener la lista.');
          var ids = d.ids,
            i = 0,
            c = {
              vinc: 0,
              novinc: 0,
              sin: 0,
              err: 0
            };
          if (!ids.length) {
            $('progresoTxt').textContent = 'No hay trámites por consultar.';
            btn.disabled = false;
            return;
          }

          function siguiente() {
            if (detener || i >= ids.length) {
              $('progresoTxt').textContent = (detener ? 'Detenido: ' : 'Terminado: ') + i + ' de ' + ids.length + ' consultados. Actualizando la lista…';
              $('btnDetenerApi').classList.add('hidden');
              setTimeout(function() {
                location.reload();
              }, 1800);
              return;
            }
            $('progresoTxt').textContent = 'Consultando ' + (i + 1) + ' de ' + ids.length + '…';
            var fd = new FormData();
            fd.append('id', ids[i]);
            pedirJson(urlUno, {
              method: 'POST',
              body: fd
            }).then(function(r) {
              if (!r.ok) {
                c.err++;
                agregarError((r.folio || ('ID ' + ids[i])) + (r.linea ? ' · ' + r.linea : '') + ': ' + (r.detalle || r.error || 'Error'));
              } else if (!r.cambio) {
                c.sin++;
              } else if (r.estado === 'VINCULADO') {
                c.vinc++;
              } else {
                c.novinc++;
              }
            }).catch(function(e) {
              c.err++;
              agregarError('ID ' + ids[i] + ': ' + e.message);
            }).then(function() {
              i++;
              $('cVinc').textContent = c.vinc;
              $('cNoVinc').textContent = c.novinc;
              $('cSin').textContent = c.sin;
              $('cErr').textContent = c.err;
              $('progresoBarra').style.width = Math.round(i * 100 / ids.length) + '%';
              siguiente();
            });
          }
          $('btnDetenerApi').classList.remove('hidden');
          siguiente();
        }).catch(function(e) {
          $('progresoTxt').textContent = e.message;
          btn.disabled = false;
        });
      }
    })();
  </script>

  <script>
    // ----- BAIT: vinculación manual desde el selector de la fila -----
    (function() {
      var URL_MANUAL = <?= json_encode(url('vinculacion/gestionarManual')) ?>;
      document.addEventListener('change', function(e) {
        var sel = e.target.closest ? e.target.closest('select[data-vinc-manual]') : null;
        if (!sel || !sel.value) return;
        var valor = sel.value;
        var msg = '¿Marcar ' + sel.dataset.folio + ' (BAIT) como ' + valor + '?';
        var cancelar = function() { sel.value = ''; };
        var guardar = function() {
          sel.disabled = true;
          var datos = new FormData();
          datos.append('id', sel.dataset.vincManual);
          datos.append('valor', valor);
          fetch(URL_MANUAL, { method: 'POST', body: datos, credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(j) {
              if (!j.ok) throw new Error(j.error || 'No se pudo guardar.');
              location.reload();   // actualiza pestañas y contadores
            })
            .catch(function(err) {
              alert(err.message || 'No se pudo guardar.');
              sel.disabled = false;
              cancelar();
            });
        };
        if (window.pedirConfirmacion) {
          // El valor ya quedó en "valor"; el selector regresa a "Marcar manual…" por si se cancela
          window.pedirConfirmacion(msg, guardar);
          cancelar();
        } else if (confirm(msg)) {
          guardar();
        } else {
          cancelar();
        }
      });
    })();
  </script>

<?php elseif (empty($preview)): ?>
  <section class="bg-white rounded-2xl shadow p-6 max-w-2xl">
    <form method="POST" action="<?= url('vinculacion/index') ?>" enctype="multipart/form-data" class="space-y-4" id="formVinculacion">
      <input type="hidden" name="accion" value="previsualizar">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-5">Archivo (.xlsx o .csv)</label>
        <input type="file" name="archivo" required accept=".xlsx,.csv"
          class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium hover:file:bg-indigo-100">
      </div>
      <div class="flex justify-end">
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Revisar archivo" aria-label="Revisar archivo"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true">
            <path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5z" stroke-linejoin="round" />
            <path d="M14 3v5h5M9 14l2 2 4-4" stroke-linecap="round" stroke-linejoin="round" />
          </svg><span>Revisar archivo</span></button>
      </div>
    </form>
  </section>

<?php else:
  $c = $preview['cuenta'];
  $badge = function ($estado) {
    $map = ['OK' => 'bg-green-100 text-green-700', 'AVISO' => 'bg-amber-100 text-amber-700', 'ERROR' => 'bg-red-100 text-red-700'];
    $txt = ['OK' => 'Se actualizará', 'AVISO' => 'Aviso', 'ERROR' => 'Error'];
    return '<span class="inline-block px-2 py-1 rounded-full text-xs font-semibold ' . $map[$estado] . '">' . $txt[$estado] . '</span>';
  };
?>
  <section class="mb-4">
    <p class="text-sm text-slate-600 mb-3">Archivo: <strong><?= htmlspecialchars($preview['archivo']) ?></strong></p>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
      <div class="bg-white rounded-xl shadow p-4">
        <p class="text-slate-500">Filas leídas</p>
        <p class="text-2xl font-bold text-slate-800"><?= (int) $c['total'] ?></p>
      </div>
      <div class="bg-white rounded-xl shadow p-4">
        <p class="text-slate-500">Se actualizarán</p>
        <p class="text-2xl font-bold text-green-600"><?= (int) $c['importar'] ?></p>
      </div>
      <div class="bg-white rounded-xl shadow p-4">
        <p class="text-slate-500">Avisos</p>
        <p class="text-2xl font-bold text-amber-600"><?= (int) $c['avisos'] ?></p>
      </div>
      <div class="bg-white rounded-xl shadow p-4">
        <p class="text-slate-500">Con error (no se guardan)</p>
        <p class="text-2xl font-bold text-red-600"><?= (int) $c['errores'] ?></p>
      </div>
    </div>
  </section>

  <div class="bg-white rounded-2xl shadow overflow-x-auto mb-4">
    <table class="min-w-full text-sm">
      <thead class="bg-slate-800 text-slate-200 text-left">
        <tr>
          <th class="px-4 py-3">Fila</th>
          <th class="px-4 py-3">Línea</th>
          <th class="px-4 py-3">Estatus</th>
          <th class="px-4 py-3">Solicitud</th>
          <th class="px-4 py-3">Resultado</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($preview['filas'] as $r): ?>
          <tr class="<?= $r['estado'] === 'ERROR' ? 'bg-red-50/40' : '' ?>">
            <td class="px-4 py-2 text-slate-500"><?= (int) $r['fila'] ?></td>
            <td class="px-4 py-2 font-medium text-slate-800"><?= htmlspecialchars($r['linea']) ?></td>
            <td class="px-4 py-2 text-slate-600"><?= htmlspecialchars($r['estatus'] ?: ($r['estatus_txt'] ?: '—')) ?></td>
            <td class="px-4 py-2 text-slate-600">
              <?php if ($r['solicitud_id']): ?>
                <a class="text-indigo-600 hover:underline" target="_blank" rel="noopener" href="<?= url('pospago/detalle/' . $r['solicitud_id']) ?>"><?= sprintf('POS-%06d', $r['solicitud_id']) ?></a>
                <span class="text-xs text-slate-400">· <?= htmlspecialchars($r['cliente']) ?></span>
                <?php else: ?>—<?php endif; ?>
            </td>
            <td class="px-4 py-2">
              <?= $badge($r['estado']) ?>
              <?php if ($r['mensaje']): ?><span class="block text-xs text-slate-500 mt-1"><?= htmlspecialchars($r['mensaje']) ?></span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-3">
    <a href="<?= url('vinculacion/index') ?>" class="px-4 py-2.5 text-sm font-medium text-center text-slate-600 hover:text-slate-800">Cancelar / subir otro archivo</a>
    <?php if ($c['importar'] > 0): ?>
      <form method="POST" action="<?= url('vinculacion/index') ?>">
        <input type="hidden" name="accion" value="confirmar">
        <input type="hidden" name="token" value="<?= htmlspecialchars($preview['token']) ?>">
        <button type="submit"
          data-confirmar="¿Guardar <?= (int) $c['importar'] ?> registro(s)? Las filas con error no se guardarán." class="w-full sm:w-auto bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
          Confirmar y guardar <?= (int) $c['importar'] ?> registro(s)
        </button>
      </form>
    <?php else: ?>
      <p class="text-sm text-red-600 self-center">No hay registros válidos para guardar. Corrige el archivo y vuelve a subirlo.</p>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>