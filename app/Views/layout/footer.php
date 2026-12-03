</main>

    </div>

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
    <script src="<?= URLROOT ?>/assets/js/cargando.js"></script>
    </body>

    </html>