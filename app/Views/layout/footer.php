</main>

    </div>

    <?php if (!empty($seguimientoAvisos)): ?>
    <!-- =====================================================
         AVISO OBLIGATORIO: seguimiento del primer pago (VENDEDOR)
         No se puede cerrar (sin ×, sin Esc, sin clic afuera) hasta
         que el vendedor pulse "Enterado".
    ====================================================== -->
    <div id="modalSeguimiento" class="fixed inset-0 z-[9000] flex items-center justify-center bg-black/50 px-4 py-6"
         role="alertdialog" aria-modal="true" aria-labelledby="tituloSeguimiento" aria-describedby="textoSeguimiento">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col">
        <div class="p-5 sm:p-6 pb-3 flex items-start gap-3">
          <div class="shrink-0 w-10 h-10 rounded-full flex items-center justify-center bg-amber-100 text-amber-600">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true"><path d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </div>
          <div>
            <h3 id="tituloSeguimiento" class="text-lg font-bold text-slate-800">Tienes solicitudes para dar seguimiento</h3>
            <p id="textoSeguimiento" class="text-sm text-slate-600 mt-1">
              <?= count($seguimientoAvisos) === 1 ? 'Esta solicitud ya cumplió' : 'Estas ' . count($seguimientoAvisos) . ' solicitudes ya cumplieron' ?>
              <?= (int) SolicitudPospago::DIAS_SEGUIMIENTO ?> días o más desde su creación. Recuérdale al cliente por WhatsApp que se acerca su primer pago
              y después adjunta la captura de la conversación en <strong>Pospago › Seguimiento de pagos</strong>.
            </p>
          </div>
        </div>

        <div class="px-5 sm:px-6 overflow-y-auto">
          <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left">
              <tr>
                <th class="px-3 py-2">Folio</th>
                <th class="px-3 py-2">Nombre</th>
                <th class="px-3 py-2 whitespace-nowrap">Fecha de creación</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($seguimientoAvisos as $av): ?>
                <tr>
                  <td class="px-3 py-2 font-medium text-slate-800 whitespace-nowrap"><?= sprintf('POS-%06d', $av['id']) ?></td>
                  <td class="px-3 py-2 text-slate-700"><?= htmlspecialchars($av['nombre_completo']) ?></td>
                  <td class="px-3 py-2 text-slate-500 whitespace-nowrap"><?= htmlspecialchars(date('d/m/Y', strtotime($av['fecha_creacion']))) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <form method="POST" action="<?= url('pospago/seguimientoEnterado') ?>" class="p-5 sm:p-6 pt-4 border-t border-slate-100 mt-3 flex justify-end">
          <?php foreach ($seguimientoAvisos as $av): ?>
            <input type="hidden" name="ids[]" value="<?= (int) $av['id'] ?>">
          <?php endforeach; ?>
          <button type="submit" id="btnEnteradoSeguimiento"
                  class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-6 py-2.5 text-sm transition">
            Enterado
          </button>
        </form>
      </div>
    </div>
    <script>
      // Bloquea el desplazamiento de la página y mantiene el foco dentro del aviso
      (function () {
        document.documentElement.style.overflow = 'hidden';
        var btn = document.getElementById('btnEnteradoSeguimiento');
        if (btn) btn.focus();
        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape') { e.stopImmediatePropagation(); e.preventDefault(); }
          if (e.key === 'Tab' && btn) { e.preventDefault(); btn.focus(); }
        }, true);
      })();
    </script>
    <?php endif; ?>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8'
                        }
                    }
                }
            }
        }

        /* =========================================================
           SIDEBAR
        ========================================================= */
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (!sidebar || !overlay) return;

            const isOpen = sidebar.classList.contains('translate-x-0');

            if (isOpen) {
                sidebar.classList.remove('translate-x-0');
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            } else {
                sidebar.classList.remove('-translate-x-full');
                sidebar.classList.add('translate-x-0');
                overlay.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeSidebarMobile() {
            if (window.innerWidth >= 1024) return;

            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (!sidebar || !overlay) return;

            sidebar.classList.remove('translate-x-0');
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        /* =========================================================
           SUBMENÚS
        ========================================================= */
        function toggleSubmenuStock() {
            const menu = document.getElementById('submenuStock');
            const icono = document.getElementById('iconoChevronStock');
            if (!menu) return;
            menu.classList.toggle('hidden');
            if (icono) icono.classList.toggle('rotate-90');
        }

        function toggleSubmenuVentas() {
            const menu = document.getElementById('submenuVentas');
            const icono = document.getElementById('iconoChevronVentas');
            if (!menu) return;
            menu.classList.toggle('hidden');
            if (icono) icono.classList.toggle('rotate-90');
        }

        function toggleSubmenuRevision() {
            const menu = document.getElementById('submenuRevision');
            const icono = document.getElementById('iconoChevronRevision');
            if (!menu) return;
            menu.classList.toggle('hidden');
            if (icono) icono.classList.toggle('rotate-90');
        }

        /* =========================================================
           ESCAPE Y REDIMENSIONAMIENTO
        ========================================================= */
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeSidebarMobile();
            }
        });

        window.addEventListener('resize', function() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (!sidebar || !overlay) return;

            if (window.innerWidth >= 1024) {
                sidebar.classList.remove('-translate-x-full');
                sidebar.classList.add('translate-x-0');
                overlay.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        });

        /* =========================================================
           MODAL CSV (Stock) - solo existe en stock/esim
        ========================================================= */
        function abrirModalCsv() {
            var modal = document.getElementById('modalCsv');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function cerrarModalCsv() {
            var modal = document.getElementById('modalCsv');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        (function() {
            var modalCsv = document.getElementById('modalCsv');
            if (!modalCsv) return;

            modalCsv.addEventListener('click', function(e) {
                if (e.target === this) cerrarModalCsv();
            });

            <?php if (!empty($error)): ?>
                abrirModalCsv();
            <?php endif; ?>
        })();

        /* =========================================================
           MODAL RECHAZO (Revisión) - solo existe en revision/esim
        ========================================================= */
        function abrirModalRechazo(chipId, icc) {
            var modal = document.getElementById('modalRechazo');
            if (!modal) return;

            document.getElementById('campoChipIdRechazo').value = chipId;
            document.getElementById('textoIccRechazo').textContent = icc;
            document.getElementById('selectMotivoRechazo').value = ''; // vuelve a "SELECCIONAR"

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function cerrarModalRechazo() {
            var modal = document.getElementById('modalRechazo');
            if (!modal) return;

            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('selectMotivoRechazo').value = '';
        }

        (function() {
            var modalRechazo = document.getElementById('modalRechazo');
            if (!modalRechazo) return;

            modalRechazo.addEventListener('click', function(e) {
                if (e.target === this) cerrarModalRechazo();
            });
        })();

   /* =========================================================
   BUSCADOR EN TIEMPO REAL (Revisión y Stock)
========================================================= */
(function() {
    // Funciona con el input/tbody que exista en la página actual
    var input = document.getElementById('buscadorRevision') || document.getElementById('buscadorStock');
    if (!input) return;

    var btnLimpiar = document.getElementById('limpiarBusqueda');
    var contador   = document.getElementById('contadorResultados');
    var filas      = Array.prototype.slice.call(
        document.querySelectorAll('#tbodyRevision .fila-chip, #tbodyStock .fila-chip')
    );
    var filaVacia  = document.getElementById('filaSinResultados');
    var textoVacio = document.getElementById('textoSinResultados');
    var total      = filas.length;

    // Minúsculas y sin acentos
    function normalizar(s) {
        return (s || '').toString()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase();
    }

    var indice = filas.map(function(fila) {
        return normalizar(fila.getAttribute('data-buscar'));
    });

    function filtrar() {
        var consulta = input.value.trim();
        var terminos = normalizar(consulta).split(/\s+/).filter(Boolean);
        var visibles = 0;

        filas.forEach(function(fila, i) {
            var coincide = terminos.every(function(t) {
                return indice[i].indexOf(t) !== -1;
            });
            fila.classList.toggle('hidden', !coincide);
            if (coincide) visibles++;
        });

        if (btnLimpiar) btnLimpiar.classList.toggle('hidden', consulta === '');

        if (contador) {
            if (total === 0) {
                contador.textContent = '';
            } else if (terminos.length === 0) {
                contador.textContent = total + ' registro' + (total === 1 ? '' : 's');
            } else {
                contador.textContent = visibles + ' de ' + total;
            }
        }

        if (filaVacia) {
            var sinResultados = total > 0 && visibles === 0;
            filaVacia.classList.toggle('hidden', !sinResultados);
            if (textoVacio) textoVacio.textContent = consulta;
        }
    }

    window.limpiarBuscador = function() {
        input.value = '';
        filtrar();
        input.focus();
    };

    input.addEventListener('input', filtrar);
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') window.limpiarBuscador();
    });

    filtrar(); // contador inicial
})();
    </script>
    <script>
        // Datos de la sesión para assets/js/app.js (control de inactividad)
        window.APP_SESION = {
            restante: <?= (int) max(0, Controller::limiteInactividad() - (time() - ($_SESSION['ultima_actividad'] ?? time()))) ?>,
            urlKeepalive: <?= json_encode(url('auth/keepalive')) ?>,
            urlExpirada: <?= json_encode(url('auth/logout/expirada')) ?>,
            urlSalir: <?= json_encode(url('auth/logout')) ?>
        };
    </script>
    <script src="<?= URLROOT ?>/assets/js/app.js"></script>
    <script src="<?= URLROOT ?>/assets/js/cargando.js?v=<?= @filemtime(__DIR__ . '/../../../assets/js/cargando.js') ?>"></script>
    <script src="<?= URLROOT ?>/assets/js/busqueda-vivo.js?v=<?= @filemtime(__DIR__ . '/../../../assets/js/busqueda-vivo.js') ?>"></script>
    </body>

    </html>