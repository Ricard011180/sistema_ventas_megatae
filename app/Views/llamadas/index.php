<?php require __DIR__ . '/../layout/header.php'; ?>
<?php
$colorGestion = [
  'CONTESTO'  => 'bg-green-50 text-green-700 border-green-300',
  'BUZON'     => 'bg-amber-50 text-amber-700 border-amber-300',
  'NO_EXISTE' => 'bg-red-50 text-red-700 border-red-300',
  'ACTIVA_CONTESTO'    => 'bg-emerald-50 text-emerald-700 border-emerald-300',
  'ACTIVA_NO_CONTESTO' => 'bg-sky-50 text-sky-700 border-sky-300',
];
$qs = '&buscar=' . urlencode($filtros['buscar']) . '&gestion=' . urlencode($filtros['gestion']);
?>

<div class="flex items-center justify-between mb-6 gap-4 flex-wrap">
  <div>
    <h2 class="text-2xl font-bold text-slate-800">Pospago · Gestión de llamadas</h2>
    <p class="text-sm text-slate-500 mt-1" id="totalTxt"><?= (int) $total ?> solicitud(es) pendientes.</p>
  </div>

  <form id="formFiltros" method="GET" action="<?= url('llamadas/index') ?>" class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
    <input type="hidden" name="url" value="llamadas/index">
    <input type="text" name="buscar" autocomplete="off" value="<?= htmlspecialchars($filtros['buscar']) ?>"
      placeholder="Nombre, CURP, teléfono o ID"
      class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <select name="gestion" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
      <option value="">Todos</option>
      <option value="SIN" <?= $filtros['gestion'] === 'SIN' ? 'selected' : '' ?>>SIN GESTIÓN</option>
      <option value="BUZON" <?= $filtros['gestion'] === 'BUZON' ? 'selected' : '' ?>>BUZON</option>
      <option value="NO_EXISTE" <?= $filtros['gestion'] === 'NO_EXISTE' ? 'selected' : '' ?>>NO EXISTE</option>
      <option value="ACTIVA_CONTESTO" <?= $filtros['gestion'] === 'ACTIVA_CONTESTO' ? 'selected' : '' ?>>ACTIVA CONTESTO</option>
      <option value="ACTIVA_NO_CONTESTO" <?= $filtros['gestion'] === 'ACTIVA_NO_CONTESTO' ? 'selected' : '' ?>>ACTIVA NO CONTESTO</option>
    </select>
    <noscript><button class="bg-indigo-600 text-white text-sm font-medium rounded-lg px-4 py-2">Buscar</button></noscript>
  </form>
</div>

<!-- Reporte de pago: último filtro de validación (gestionado en el rango, por defecto ayer, con resultado ACTIVA) -->
<?php
$mismoDia = ($pagoDesde === $pagoHasta);
$periodoTxt = $mismoDia
  ? 'el ' . date('d/m/Y', strtotime($pagoDesde))
  : 'del ' . date('d/m/Y', strtotime($pagoDesde)) . ' al ' . date('d/m/Y', strtotime($pagoHasta));
$campoFecha = 'w-[9.5rem] rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500';
?>
<section class="bg-white rounded-2xl shadow mb-5 px-5 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
  <div>
    <p class="text-sm text-slate-500">
      <span id="totalPagoTxt" class="font-medium text-slate-700"><?= (int) $totalPago ?> trámite(s) <?= htmlspecialchars($periodoTxt) ?>.</span>
    </p>
  </div>
  <form id="formPago" method="GET" action="<?= url('llamadas/reportePago') ?>" data-sin-carga class="flex flex-wrap items-center gap-2 shrink-0">
    <input type="hidden" name="url" value="llamadas/reportePago">
    <span class="text-xs font-medium uppercase tracking-wide text-slate-400 mr-1">Gestionado</span>
    <input type="date" name="pago_desde" value="<?= htmlspecialchars($pagoDesde) ?>" max="<?= date('Y-m-d') ?>" aria-label="Desde" class="<?= $campoFecha ?>">
    <span class="text-slate-400" aria-hidden="true">→</span>
    <input type="date" name="pago_hasta" value="<?= htmlspecialchars($pagoHasta) ?>" max="<?= date('Y-m-d') ?>" aria-label="Hasta" class="<?= $campoFecha ?>">
    <button type="submit"
      class="bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2 text-sm gap-2">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true">
        <path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
      <span>Descargar Excel</span>
    </button>
  </form>
</section>
<script>
  // Al cambiar el rango se actualiza el conteo (se conservan la búsqueda y el filtro de la lista)
  (function() {
    var f = document.getElementById('formPago');
    f.addEventListener('change', function(e) {
      if (e.target.type !== 'date') return;
      var p = new URLSearchParams(location.search);
      p.set('url', 'llamadas/index');
      p.set('pago_desde', f.pago_desde.value);
      p.set('pago_hasta', f.pago_hasta.value);
      p.delete('pagina');
      fetch(location.pathname + '?' + p.toString(), {
          credentials: 'same-origin'
        })
        .then(function(r) {
          return r.text();
        })
        .then(function(html) {
          var n = new DOMParser().parseFromString(html, 'text/html').getElementById('totalPagoTxt');
          if (n) {
            document.getElementById('totalPagoTxt').textContent = n.textContent;
            history.replaceState(null, '', '?' + p.toString());
          }
        });
    });
  })();
</script>

<p id="avisoGestion" role="status" class="hidden mb-3 rounded-lg border text-sm px-4 py-2"></p>

<div id="resultados" class="transition-opacity">
  <div class="bg-white rounded-2xl shadow overflow-x-auto">
    <table class="min-w-full text-sm whitespace-nowrap">
      <thead class="bg-slate-800 text-slate-200 text-left">
        <tr>
          <th class="px-4 py-3">ID</th>
          <th class="px-4 py-3">Número asignado</th>
          <th class="px-4 py-3">Compañía</th>
          <th class="px-4 py-3">Cliente</th>
          <th class="px-4 py-3">Plan</th>
          <th class="px-4 py-3">Asesor</th>
          <th class="px-4 py-3">SNS gestionada</th>
          <th class="px-4 py-3">Gestión</th>
          <th class="px-4 py-3">Gestionó</th>
          <th class="px-4 py-3">Fecha gestión</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($filas as $r): $g = $r['gestion_llamada'] ?? ''; ?>
          <tr class="hover:bg-slate-50" data-id="<?= (int) $r['id'] ?>">
            <td class="px-4 py-3 font-medium text-slate-800"><?= sprintf('POS-%06d', $r['id']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['numero_asignado'] ?? '—') ?></td>
            <td class="px-4 py-3"><?= badgeCompania($r['compania_original'] ?? null) ?></td>
            <td class="px-4 py-3 text-slate-700"><?= htmlspecialchars($r['nombre_completo']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['plan_nombre']) ?></td>
            <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['asesor_nombre']) ?></td>
            <td class="px-4 py-3 text-slate-500"><?= !empty($r['gestion_sns_fecha']) ? htmlspecialchars(date('d/m/Y', strtotime($r['gestion_sns_fecha']))) : '—' ?></td>
            <td class="px-4 py-3">
              <select class="sel-gestion rounded-lg border px-2 py-1.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500
                             <?= $colorGestion[$g] ?? 'border-slate-300 bg-white text-slate-600' ?>"
                <?= $g !== '' ? 'disabled title="Ya gestionada: no se puede modificar"' : (!empty($soloLectura) ? 'disabled title="Solo consulta: tu usuario no puede gestionar"' : '') ?>
                data-actual="<?= htmlspecialchars($g) ?>">
                <option value="" disabled <?= $g === '' ? 'selected' : '' ?>>SELECCIONAR</option>
                <option value="BUZON" <?= $g === 'BUZON' ? 'selected' : '' ?>>BUZON</option>
                <option value="NO_EXISTE" <?= $g === 'NO_EXISTE' ? 'selected' : '' ?>>NO EXISTE</option>
                <option value="ACTIVA_CONTESTO" <?= $g === 'ACTIVA_CONTESTO' ? 'selected' : '' ?>>ACTIVA CONTESTO</option>
                <option value="ACTIVA_NO_CONTESTO" <?= $g === 'ACTIVA_NO_CONTESTO' ? 'selected' : '' ?>>ACTIVA NO CONTESTO</option>
              </select>
            </td>
            <td class="px-4 py-3 text-slate-600 celda-usuario"><?= htmlspecialchars($r['usuario_gestion_llamada'] ?? '—') ?></td>
            <td class="px-4 py-3 text-slate-500 celda-fecha"><?= !empty($r['fecha_gestion_llamada_pago']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($r['fecha_gestion_llamada_pago']))) : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($filas)): ?>
          <tr>
            <td colspan="11" class="px-4 py-6 text-center text-slate-400">No hay solicitudes para gestionar.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($paginas > 1): ?>
    <div class="flex items-center justify-between mt-4 text-sm">
      <span class="text-slate-500">Página <?= $pagina ?> de <?= $paginas ?></span>
      <div class="flex gap-2">
        <?php $base = url('llamadas/index') . $qs; ?>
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
  var URL_GESTIONAR = <?= json_encode(url('llamadas/gestionar')) ?>;
  var COLORES = {
    CONTESTO: ['bg-green-50', 'text-green-700', 'border-green-300'],
    BUZON: ['bg-amber-50', 'text-amber-700', 'border-amber-300'],
    NO_EXISTE: ['bg-red-50', 'text-red-700', 'border-red-300'],
    ACTIVA_CONTESTO: ['bg-emerald-50', 'text-emerald-700', 'border-emerald-300'],
    ACTIVA_NO_CONTESTO: ['bg-sky-50', 'text-sky-700', 'border-sky-300']
  };
  var TODAS = ['bg-green-50', 'text-green-700', 'border-green-300', 'bg-amber-50', 'text-amber-700', 'border-amber-300',
    'bg-red-50', 'text-red-700', 'border-red-300',
    'bg-emerald-50', 'text-emerald-700', 'border-emerald-300', 'bg-sky-50', 'text-sky-700', 'border-sky-300', 'bg-white', 'text-slate-600', 'border-slate-300'
  ];

  function pintar(sel, valor) {
    TODAS.forEach(function(c) {
      sel.classList.remove(c);
    });
    (COLORES[valor] || ['bg-white', 'text-slate-600', 'border-slate-300']).forEach(function(c) {
      sel.classList.add(c);
    });
  }
  var temporizadorAviso = null;
  // tipo: 'ok' (verde, se oculta solo) o 'error' (rojo, se queda hasta el siguiente cambio)
  function aviso(msg, tipo) {
    var a = document.getElementById('avisoGestion');
    clearTimeout(temporizadorAviso);
    a.textContent = msg || '';
    a.classList.toggle('hidden', !msg);
    ['bg-green-50', 'border-green-200', 'text-green-700', 'bg-red-50', 'border-red-200', 'text-red-700'].forEach(function(c) {
      a.classList.remove(c);
    });
    if (!msg) return;
    if (tipo === 'ok') {
      a.classList.add('bg-green-50', 'border-green-200', 'text-green-700');
      temporizadorAviso = setTimeout(function() {
        aviso('');
      }, 4000);
    } else {
      a.classList.add('bg-red-50', 'border-red-200', 'text-red-700');
    }
  }

  // Guardado automático al elegir (delegado: la tabla se reemplaza al buscar)
  document.getElementById('resultados').addEventListener('change', function(e) {
    var sel = e.target;
    if (!sel.classList || !sel.classList.contains('sel-gestion')) return;
    var fila = sel.closest('tr');
    var anterior = sel.dataset.actual || '';
    var nuevo = sel.value;
    if (nuevo === anterior) return;

    aviso('');
    sel.disabled = true;
    var datos = new URLSearchParams();
    datos.set('id', fila.dataset.id);
    datos.set('gestion', nuevo);

    fetch(URL_GESTIONAR, {
        method: 'POST',
        credentials: 'same-origin',
        body: datos
      })
      .then(function(r) {
        return r.text().then(function(t) {
          // Tolera BOM / avisos antes o después del JSON: toma lo que va de la primera { a la última }
          var i = t.indexOf('{'),
            f = t.lastIndexOf('}'),
            j = null;
          if (i !== -1 && f > i) {
            try {
              j = JSON.parse(t.slice(i, f + 1));
            } catch (e) {
              j = null;
            }
          }
          return {
            ok: r.ok,
            j: j,
            texto: t
          };
        });
      })
      .then(function(res) {
        if (!res.j) {
          var esLogin = /<form|login|iniciar sesi/i.test(res.texto);
          throw new Error(esLogin ?
            'Tu sesión expiró. Recarga la página e inicia sesión de nuevo.' :
            'Respuesta inesperada del servidor (' + (res.texto || '').replace(/\s+/g, ' ').slice(0, 160) + ')');
        }
        if (!res.ok || !res.j.ok) {
          throw new Error(res.j.error || 'No se pudo guardar.');
        }
        sel.dataset.actual = nuevo;
        pintar(sel, nuevo);
        sel.dataset.bloqueado = '1'; // queda inhabilitado tras gestionarse
        fila.querySelector('.celda-usuario').textContent = res.j.usuario || '—';
        fila.querySelector('.celda-fecha').textContent = res.j.fecha || '—';
        var etiqueta = res.j.etiqueta || nuevo.replace(/_/g, ' ');
        var cliente = fila.children[1] ? fila.children[1].textContent.trim() : '';
        aviso('Se gestionó correctamente: ' + cliente + ' → ' + etiqueta + '.', 'ok');
      })
      .catch(function(err) {
        sel.value = anterior; // vuelve al valor que tenía
        aviso(err.message, 'error');
      })
      .then(function() {
        sel.disabled = sel.dataset.bloqueado === '1';
      });
  });

  // Búsqueda dinámica
  (function() {
    var form = document.getElementById('formFiltros');
    var caja = document.getElementById('resultados');
    var total = document.getElementById('totalTxt');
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
          var t = doc.getElementById('totalTxt');
          if (t) total.innerHTML = t.innerHTML;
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
    form.addEventListener('change', function(e) {
      if (e.target.name === 'gestion') {
        clearTimeout(temporizador);
        buscar();
      }
    });
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      clearTimeout(temporizador);
      buscar();
    });
  })();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>