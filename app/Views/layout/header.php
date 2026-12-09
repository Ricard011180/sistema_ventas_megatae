<?php require_once __DIR__ . '/_compania.php'; ?>
<!DOCTYPE html>
<html lang="es">

<head>

  <meta charset="UTF-8">

  <meta name="viewport"
    content="width=device-width, initial-scale=1.0">
  <title>
    <?= htmlspecialchars(SITENAME) ?>
    <?= isset($tituloPagina) ? ' - ' . htmlspecialchars($tituloPagina) : '' ?>
  </title>
  <!-- Favicon -->
  <link
    rel="icon"
    type="image/svg+xml"
    href="<?= URLROOT ?>/assets/img/logo.png">
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Tipografía y capa de diseño global -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="<?= URLROOT ?>/assets/css/app.css?v=<?= @filemtime(__DIR__ . '/../../../assets/css/app.css') ?>">
</head>

<body class="bg-slate-100 min-h-screen">
<?php
  // Usuario que solo debe ver las opciones Reportes y Ofertas.
  // Se compara contra el valor guardado en $_SESSION['correo'].
  $correoSesion = strtoupper(trim((string) ($_SESSION['correo'] ?? '')));
  $esUsuarioSoloReportesOfertas = ($correoSesion === 'ENCARGADO_01');
  $rolSesion = strtoupper(trim((string) ($_SESSION['rol'] ?? '')));

  // Seguimiento del primer pago (solo VENDEDOR): avisos sin confirmar (modal obligatorio
  // en el footer) y cuántos seguimientos le faltan por evidenciar (contador del menú).
  $seguimientoAvisos = [];
  $seguimientoPendientes = 0;
  if ($rolSesion === 'VENDEDOR' && !empty($_SESSION['usuario_id'])) {
      try {
          require_once __DIR__ . '/../../Models/SolicitudPospago.php';
          $modeloSeguimiento = new SolicitudPospago();
          $seguimientoAvisos = $modeloSeguimiento->seguimientoPorEnterar((int) $_SESSION['usuario_id']);
          $seguimientoPendientes = $modeloSeguimiento->contarSeguimiento((int) $_SESSION['usuario_id'], 'pendientes');
          unset($modeloSeguimiento);
      } catch (Throwable $e) {
          // Si aún no se aplica la migración de la BD, el sistema sigue funcionando sin el aviso
          $seguimientoAvisos = [];
          $seguimientoPendientes = 0;
      }
  }
?>
  <div class="flex min-h-screen">
    <div
      id="sidebarOverlay"
      class="fixed inset-0 z-40 hidden bg-black/50 backdrop-blur-sm lg:hidden"
      onclick="toggleSidebar()">
    </div>
    <button
      id="mobileMenuButton"
      type="button"
      onclick="toggleSidebar()"
      aria-label="Abrir menú"
      class="
            fixed
            top-4
            left-4
            z-30
            flex
            h-11
            w-11
            items-center
            justify-center
            rounded-xl
            bg-slate-900
            text-white
            shadow-lg
            transition
            hover:bg-slate-800
            lg:hidden
        ">
      <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        class="h-6 w-6">
        <path
          d="M4 6h16M4 12h16M4 18h16"
          stroke-linecap="round" />
      </svg>
    </button>

    <aside
      id="sidebar"
      class="
            fixed
            inset-y-0
            left-0
            z-50
            flex
            w-72
            flex-col
            bg-slate-900
            text-slate-100
            shadow-2xl
            transform
            -translate-x-full
            transition-transform
            duration-300
            ease-in-out
            lg:static
            lg:w-64
            lg:translate-x-0
            lg:shadow-none
        ">
      <div
        class="
                border-b
                border-slate-700
                px-5
                py-5
                sm:px-6
            ">
        <div class="flex items-center justify-between">
          <div class="flex min-w-0 items-center gap-3">

            <div
              class="
                            flex
                            h-11
                            w-11
                            shrink-0
                            items-center
                            justify-center
                            rounded-xl
                            shadow-sm
                        ">
              <img
                src="<?= URLROOT ?>/assets/img/logo.png"
                alt="<?= htmlspecialchars(SITENAME) ?>"
                class="
                                h-9
                                w-9
                                object-contain
                            ">
            </div>
            <!-- INFORMACIÓN -->
            <div class="min-w-0">
              <h1
                class="
                                truncate
                                text-base
                                font-bold
                                leading-tight
                                tracking-wide
                                sm:text-lg
                            ">
                <?= htmlspecialchars(SITENAME) ?>
              </h1>
              <p
                class="
                                mt-1
                                truncate
                                text-xs
                                text-slate-400
                            ">

                ROL:
                <?= htmlspecialchars($_SESSION['rol']) ?>
              </p>
            </div>
          </div>
          <!-- BOTÓN CERRAR MÓVIL -->
          <button
            type="button"
            onclick="toggleSidebar()"
            aria-label="Cerrar menú"
            class="
                        rounded-lg
                        p-2
                        text-slate-400
                        transition
                        hover:bg-slate-800
                        hover:text-white
                        lg:hidden
                    ">
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              class="h-5 w-5">
              <path
                d="M6 6l12 12M18 6L6 18"
                stroke-linecap="round" />
            </svg>
          </button>
        </div>
      </div>
      <nav
        class="
                flex-1
                space-y-1
                overflow-y-auto
                px-3
                py-4
                text-sm
            ">

        <!-- =============================================
                 PANEL
            ============================================== -->

        <a
          href="<?= url('dashboard/index') ?>"
          onclick="closeSidebarMobile()"
          class="
                    flex
                    items-center
                    gap-3
                    rounded-lg
                    px-3
                    py-2.5

                    transition

                    hover:bg-slate-700

                    <?= ($vistaActual ?? '') === 'panel'
                      ? 'bg-slate-700 font-medium text-white'
                      : 'text-slate-200'
                    ?>
                ">

          <!-- Home -->

          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            class="h-5 w-5 shrink-0">

            <path
              d="M3 11.5L12 4l9 7.5"
              stroke-linecap="round"
              stroke-linejoin="round" />

            <path
              d="M5 10v9h14v-9"
              stroke-linecap="round"
              stroke-linejoin="round" />

            <path
              d="M9 19v-5h6v5"
              stroke-linecap="round"
              stroke-linejoin="round" />

          </svg>

          <span>Panel</span>

        </a>




        <?php if (!$esUsuarioSoloReportesOfertas): ?>

        <!-- =============================================
                 USUARIOS
            ============================================== -->

        <?php if ($_SESSION['rol'] === 'ADMIN'): ?>

          <a
            href="<?= url('usuario/index') ?>"
            onclick="closeSidebarMobile()"
            class="
                        flex
                        items-center
                        gap-3
                        rounded-lg
                        px-3
                        py-2.5

                        transition

                        hover:bg-slate-700

                        <?= ($vistaActual ?? '') === 'usuarios'
                          ? 'bg-slate-700 font-medium text-white'
                          : 'text-slate-200'
                        ?>
                    ">


            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.7"
              class="h-5 w-5 shrink-0">

              <path
                d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"
                stroke-linecap="round" />

              <circle
                cx="9"
                cy="7"
                r="4" />

              <path
                d="M22 21v-2a4 4 0 00-3-3.87
                               M16 3.13a4 4 0 010 7.75"
                stroke-linecap="round" />

            </svg>

            <span>Usuarios</span>

          </a>

        <?php endif; ?>



        <!-- =============================================
                 STOCK
            ============================================== -->

        <?php if (in_array($_SESSION['rol'], ['ADMIN', 'ACTIVACION'])): ?>

          <div>

            <button
              type="button"
              onclick="toggleSubmenuStock()"
              class="
                            flex
                            w-full
                            items-center
                            justify-between

                            rounded-lg
                            px-3
                            py-2.5

                            text-left

                            transition

                            hover:bg-slate-700
                        ">


              <span class="flex items-center gap-3">


                <!-- CHIP -->

                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.6"
                  class="h-5 w-5 shrink-0">

                  <rect
                    x="7"
                    y="7"
                    width="10"
                    height="10"
                    rx="1.5" />

                  <path
                    d="
                                        M9 3v4
                                        M15 3v4
                                        M9 17v4
                                        M15 17v4
                                        M3 9h4
                                        M3 15h4
                                        M17 9h4
                                        M17 15h4
                                    "
                    stroke-linecap="round" />

                </svg>


                <span>Stock</span>

              </span>



              <!-- CHEVRON -->

              <svg
                id="iconoChevronStock"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                class="
                                h-4
                                w-4
                                transition-transform
                                <?= ($vistaActual ?? '') === 'stock-esim'
                                  ? 'rotate-90'
                                  : ''
                                ?>
                            ">

                <path
                  d="M9 6l6 6-6 6"
                  stroke-linecap="round"
                  stroke-linejoin="round" />

              </svg>

            </button>



            <!-- SUBMENU -->

            <div
              id="submenuStock"
              class="
                            pl-8
                            mt-1
                            space-y-1

                            <?= ($vistaActual ?? '') === 'stock-esim'
                              ? 'block'
                              : 'hidden'
                            ?>
                        ">


              <a
                href="<?= url('stock/esim') ?>"
                onclick="closeSidebarMobile()"
                class="
                                flex
                                items-center
                                gap-2

                                rounded-lg
                                px-3
                                py-2

                                text-sm

                                transition

                                hover:bg-slate-700

                                <?= ($vistaActual ?? '') === 'stock-esim'
                                  ? 'bg-slate-700 font-medium text-white'
                                  : 'text-slate-300'
                                ?>
                            ">


                <!-- CHIP -->

                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.6"
                  class="h-4 w-4 shrink-0">

                  <rect
                    x="7"
                    y="7"
                    width="10"
                    height="10"
                    rx="1.5" />

                  <path
                    d="
                                        M9 3v4
                                        M15 3v4
                                        M9 17v4
                                        M15 17v4
                                        M3 9h4
                                        M3 15h4
                                        M17 9h4
                                        M17 15h4
                                    "
                    stroke-linecap="round" />

                </svg>

                <span>SIM</span>

              </a>

            </div>

          </div>

        <?php endif; ?>



        <!-- =============================================
                 VENTAS
            ============================================== -->

        <?php if (in_array($_SESSION['rol'], ['VENDEDOR'])): ?>

          <div>

            <button
              type="button"
              onclick="toggleSubmenuVentas()"
              class="
                            flex
                            w-full
                            items-center
                            justify-between

                            rounded-lg
                            px-3
                            py-2.5

                            text-left

                            transition

                            hover:bg-slate-700
                        ">


              <span class="flex items-center gap-3">


                <!-- ICONO VENTAS -->

                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.6"
                  class="h-5 w-5 shrink-0">

                  <path
                    d="
                                        M20.6 12.6
                                        L12.4 20.8
                                        a2 2 0 01-2.83 0
                                        l-7.37-7.37
                                        a2 2 0 010-2.83
                                        L10.2 2.4
                                        A2 2 0 0111.6 1.8
                                        h6.6
                                        a2 2 0 012 2
                                        v6.6
                                        a2 2 0 01-.6 1.42z
                                    "
                    stroke-linejoin="round" />

                  <circle
                    cx="15.5"
                    cy="6.5"
                    r="1.5" />

                </svg>


                <span>Ventas</span>

              </span>



              <!-- CHEVRON -->

              <svg
                id="iconoChevronVentas"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                class="
                                h-4
                                w-4
                                transition-transform
                                <?= ($vistaActual ?? '') === 'venta-esim'
                                  ? 'rotate-90'
                                  : ''
                                ?>
                            ">

                <path
                  d="M9 6l6 6-6 6"
                  stroke-linecap="round"
                  stroke-linejoin="round" />

              </svg>

            </button>



            <!-- SUBMENU -->

            <div
              id="submenuVentas"
              class="
                            pl-8
                            mt-1
                            space-y-1

                            <?= ($vistaActual ?? '') === 'venta-esim'
                              ? 'block'
                              : 'hidden'
                            ?>
                        ">


              <a
                href="<?= url('venta/esim') ?>"
                onclick="closeSidebarMobile()"
                class="
                                flex
                                items-center
                                gap-2

                                rounded-lg
                                px-3
                                py-2

                                text-sm

                                transition

                                hover:bg-slate-700

                                <?= ($vistaActual ?? '') === 'venta-esim'
                                  ? 'bg-slate-700 font-medium text-white'
                                  : 'text-slate-300'
                                ?>
                            ">


                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.6"
                  class="h-4 w-4 shrink-0">

                  <rect
                    x="7"
                    y="7"
                    width="10"
                    height="10"
                    rx="1.5" />

                  <path
                    d="
                                        M9 3v4
                                        M15 3v4
                                        M9 17v4
                                        M15 17v4
                                        M3 9h4
                                        M3 15h4
                                        M17 9h4
                                        M17 15h4
                                    "
                    stroke-linecap="round" />

                </svg>

                <span>SIM</span>

              </a>

            </div>

          </div>

        <?php endif; ?>



        <!-- =============================================
                 REVISIÓN
            ============================================== -->

        <?php if (in_array($_SESSION['rol'], ['ADMIN', 'CAPTURA', 'ENCARGADO'])): ?>

          <div>

            <button
              type="button"
              onclick="toggleSubmenuRevision()"
              class="
                            flex
                            w-full
                            items-center
                            justify-between

                            rounded-lg
                            px-3
                            py-2.5

                            text-left

                            transition

                            hover:bg-slate-700
                        ">


              <span class="flex items-center gap-3">


                <!-- CHECK -->

                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.6"
                  class="h-5 w-5 shrink-0">

                  <path
                    d="M9 11l3 3L22 4"
                    stroke-linecap="round"
                    stroke-linejoin="round" />

                  <path
                    d="
                                        M21 12v7
                                        a2 2 0 01-2 2H5
                                        a2 2 0 01-2-2V5
                                        a2 2 0 012-2h11
                                    "
                    stroke-linecap="round"
                    stroke-linejoin="round" />

                </svg>


                <span>Revisión</span>

              </span>



              <!-- CHEVRON -->

              <svg
                id="iconoChevronRevision"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                class="
                                h-4
                                w-4
                                transition-transform
                                <?= ($vistaActual ?? '') === 'revision-esim'
                                  ? 'rotate-90'
                                  : ''
                                ?>
                            ">

                <path
                  d="M9 6l6 6-6 6"
                  stroke-linecap="round"
                  stroke-linejoin="round" />

              </svg>

            </button>



            <!-- SUBMENU -->

            <div
              id="submenuRevision"
              class="
                            pl-8
                            mt-1
                            space-y-1

                            <?= ($vistaActual ?? '') === 'revision-esim'
                              ? 'block'
                              : 'hidden'
                            ?>
                        ">


              <a
                href="<?= url('revision/esim') ?>"
                onclick="closeSidebarMobile()"
                class="
                                flex
                                items-center
                                gap-2

                                rounded-lg
                                px-3
                                py-2

                                text-sm

                                transition

                                hover:bg-slate-700

                                <?= ($vistaActual ?? '') === 'revision-esim'
                                  ? 'bg-slate-700 font-medium text-white'
                                  : 'text-slate-300'
                                ?>
                            ">


                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.6"
                  class="h-4 w-4 shrink-0">

                  <rect
                    x="7"
                    y="7"
                    width="10"
                    height="10"
                    rx="1.5" />

                  <path
                    d="
                                        M9 3v4
                                        M15 3v4
                                        M9 17v4
                                        M15 17v4
                                        M3 9h4
                                        M3 15h4
                                        M17 9h4
                                        M17 15h4
                                    "
                    stroke-linecap="round" />

                </svg>

                <span>SIM</span>

              </a>

            </div>

          </div>

        <?php endif; ?>
        <?php endif; // Cierra el menú general: Pospago se evalúa aparte para ENCARGADO_01 ?>



        <!-- =============================================
                 POSPAGO
            ============================================== -->

        <?php
          $rolPos = $_SESSION['rol'] ?? '';
          if (in_array($rolPos, ['VENDEDOR', 'CAPTURA', 'ADMIN', 'ENCARGADO'], true)):
            $vaPos = (string) ($vistaActual ?? '');
            $posAbierto = strpos($vaPos, 'pospago') === 0;
            $itemsPos = [];
            if (in_array($rolPos, ['VENDEDOR', 'ADMIN'], true)) {
                $itemsPos[] = ['pospago-nuevo', 'pospago/nuevo', 'Nueva solicitud'];
            }
            if ($rolPos === 'VENDEDOR') {
                $itemsPos[] = ['pospago-mis', 'pospago/misSolicitudes', 'Mis solicitudes'];
                $itemsPos[] = ['pospago-exitosos', 'pospago/misExitosos', 'Mis trámites exitosos'];
                $itemsPos[] = ['pospago-seguimiento', 'pospago/seguimiento', 'Seguimiento de pagos', $seguimientoPendientes];
            }
            if ($esUsuarioSoloReportesOfertas && $rolPos === 'ENCARGADO') {
                // ENCARGADO_01: Estatus y Vinculación (solo pendientes), SNS (gestiona lo pendiente)
                // y Llamadas (solo consulta y reporte de pago)
                $itemsPos[] = ['pospago-movistar', 'pospago/movistar', 'Gestión de estatus'];
                $itemsPos[] = ['pospago-vinculacion', 'vinculacion/index', 'Gestión de vinculación'];
                $itemsPos[] = ['pospago-sns', 'sns/index', 'Gestión SNS'];
                $itemsPos[] = ['pospago-llamadas', 'llamadas/index', 'Gestión de llamadas'];
            } elseif (in_array($rolPos, ['CAPTURA', 'ADMIN', 'ENCARGADO'], true)) {
                $itemsPos[] = ['pospago-solicitudes', 'pospago/solicitudes', 'Solicitudes'];
            }
            if ($rolPos === 'ADMIN') {
                $itemsPos[] = ['pospago-seguimiento', 'pospago/seguimiento', 'Seguimiento de pagos'];
            }
            if (!$esUsuarioSoloReportesOfertas && in_array($rolPos, ['CAPTURA', 'ADMIN', 'ENCARGADO'], true)) {
                if (in_array($rolPos, ['CAPTURA', 'ADMIN'], true) || strcasecmp((string) ($_SESSION['correo'] ?? ''), 'ENCARGADO_01') === 0) {
                    $itemsPos[] = ['pospago-movistar', 'pospago/movistar', 'Gestión de estatus'];
                }
                // Orden de los filtros de validación de pago: Estatus -> Vinculación -> SNS -> Llamadas
                $itemsPos[] = ['pospago-vinculacion', 'vinculacion/index', 'Gestión de vinculación'];
                $itemsPos[] = ['pospago-sns', 'sns/index', 'Gestión SNS'];
                $itemsPos[] = ['pospago-llamadas', 'llamadas/index', 'Gestión de llamadas'];
                $itemsPos[] = ['pospago-carga', 'carga/index', 'Carga de archivo'];
            }
        ?>
          <div>
            <button
              type="button"
              onclick="document.getElementById('submenuPospago').classList.toggle('hidden'); document.getElementById('iconoChevronPospago').classList.toggle('rotate-90');"
              class="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-left transition hover:bg-slate-700">

              <span class="flex items-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.6" class="h-5 w-5 shrink-0">
                  <rect x="7" y="2.5" width="10" height="19" rx="2" />
                  <path d="M11 18.5h2" stroke-linecap="round" />
                </svg>
                <span>Pospago</span>
              </span>

              <svg id="iconoChevronPospago" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                   stroke="currentColor" stroke-width="2"
                   class="h-4 w-4 transition-transform <?= $posAbierto ? 'rotate-90' : '' ?>">
                <path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>

            <?php
              // Las opciones "Gestión ..." se agrupan en un submenú propio ("Gestión"),
              // que se coloca donde estaba la primera de ellas.
              $gestionPos = [];
              $menuPos = [];
              foreach ($itemsPos as $it) {
                  if (stripos($it[2], 'Gestión') === 0) {
                      if (!$gestionPos) {
                          $menuPos[] = '__gestion';
                      }
                      $gestionPos[] = $it;
                  } else {
                      $menuPos[] = $it;
                  }
              }
              $gestionAbierto = in_array($vaPos, array_column($gestionPos, 0), true);
              $pintarItemPos = function ($it) use ($vaPos) { ?>
                <a href="<?= url($it[1]) ?>"
                   onclick="closeSidebarMobile()"
                   class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition hover:bg-slate-700
                          <?= $vaPos === $it[0] ? 'bg-slate-700 font-medium text-white' : 'text-slate-300' ?>">
                  <span><?= htmlspecialchars($it[2]) ?></span>
                  <?php if (!empty($it[3])): ?>
                    <span class="ml-auto min-w-[1.25rem] rounded-full bg-amber-500 px-1.5 py-0.5 text-center text-[11px] font-semibold leading-none text-white"
                          title="Seguimientos pendientes"><?= (int) $it[3] ?></span>
                  <?php endif; ?>
                </a>
            <?php }; ?>
            <div id="submenuPospago" class="pl-8 mt-1 space-y-1 <?= $posAbierto ? 'block' : 'hidden' ?>">
              <?php foreach ($menuPos as $it): ?>
                <?php if ($it === '__gestion'): ?>
                  <div>
                    <button type="button"
                            onclick="document.getElementById('submenuGestionPos').classList.toggle('hidden'); document.getElementById('iconoChevronGestionPos').classList.toggle('rotate-90');"
                            aria-expanded="<?= $gestionAbierto ? 'true' : 'false' ?>" aria-controls="submenuGestionPos"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm transition hover:bg-slate-700
                                   <?= $gestionAbierto ? 'text-white font-medium' : 'text-slate-300' ?>">
                      <span>Gestión</span>
                      <svg id="iconoChevronGestionPos" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                           stroke="currentColor" stroke-width="2"
                           class="h-3.5 w-3.5 transition-transform <?= $gestionAbierto ? 'rotate-90' : '' ?>">
                        <path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                      </svg>
                    </button>
                    <div id="submenuGestionPos" class="pl-8 mt-1 space-y-1 <?= $gestionAbierto ? 'block' : 'hidden' ?>">
                      <?php foreach ($gestionPos as $g): ?>
                        <?php $g[2] = trim(preg_replace('/^Gestión( de)?\s*/u', '', $g[2])); // "Gestión de llamadas" → "llamadas" ?>
                        <?php $g[2] = mb_strtoupper(mb_substr($g[2], 0, 1)) . mb_substr($g[2], 1); ?>
                        <?php $pintarItemPos($g); ?>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php else: ?>
                  <?php $pintarItemPos($it); ?>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>

        <?php endif; ?>

        <?php if (!$esUsuarioSoloReportesOfertas): // Reabre el menú general ?>

        <!-- =============================================
                 PRODUCTOS / REPORTES / OFERTAS
            ============================================== -->

        <?php if (!$esUsuarioSoloReportesOfertas && in_array($rolSesion, ['ADMIN', 'ENCARGADO'], true)): ?>


          <!-- PRODUCTOS -->

          <a
            href="<?= url('producto/index') ?>"
            onclick="closeSidebarMobile()"
            class="
                        flex
                        items-center
                        gap-3
                        rounded-lg
                        px-3
                        py-2.5

                        transition

                        hover:bg-slate-700

                        <?= ($vistaActual ?? '') === 'productos'
                          ? 'bg-slate-700 font-medium text-white'
                          : 'text-slate-200'
                        ?>
                    ">


            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.7"
              class="h-5 w-5 shrink-0">

              <path
                d="M21 8l-9-5-9 5 9 5 9-5z" />

              <path
                d="M3 8v9l9 5 9-5V8" />

              <path
                d="M12 13v9" />

            </svg>


            <span>Productos</span>

          </a>

        <?php endif; // Fin de PRODUCTOS para ADMIN/ENCARGADO ?>

        <?php endif; // Fin del menú general para el usuario especial ?>

        <?php if ($esUsuarioSoloReportesOfertas || in_array($rolSesion, ['ADMIN', 'ENCARGADO'], true)): ?>

          <!-- REPORTES -->

          <a
            href="<?= url('reporte/ventas') ?>"
            onclick="closeSidebarMobile()"
            class="
                        flex
                        items-center
                        gap-3
                        rounded-lg
                        px-3
                        py-2.5

                        transition

                        hover:bg-slate-700

                        <?= in_array(($vistaActual ?? ''), ['reporte-ventas', 'reporte-pospago'], true)
                          ? 'bg-slate-700 font-medium text-white'
                          : 'text-slate-200'
                        ?>
                    ">


            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.7"
              class="h-5 w-5 shrink-0">

              <path
                d="M4 20V10M12 20V4M20 20v-7"
                stroke-linecap="round"
                stroke-linejoin="round" />

            </svg>


            <span>Reportes</span>

          </a>



          <!-- OFERTAS -->

          <a
            href="<?= url('oferta/index') ?>"
            onclick="closeSidebarMobile()"
            class="
                        flex
                        items-center
                        gap-3
                        rounded-lg
                        px-3
                        py-2.5

                        transition

                        hover:bg-slate-700

                        <?= ($vistaActual ?? '') === 'ofertas'
                          ? 'bg-slate-700 font-medium text-white'
                          : 'text-slate-200'
                        ?>
                    ">


            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.7"
              class="h-5 w-5 shrink-0">

              <rect
                x="3"
                y="5"
                width="18"
                height="14"
                rx="2" />

              <circle
                cx="8.5"
                cy="10"
                r="1.5" />

              <path
                d="M21 16l-5.5-5.5L3 19"
                stroke-linecap="round" />

            </svg>


            <span>Ofertas</span>

          </a>


        <?php endif; ?>


      </nav>



      <!-- =================================================
             USUARIO / CERRAR SESIÓN
        ================================================== -->

      <div
        class="
                border-t
                border-slate-700
                px-5
                py-4
                sm:px-6
            ">


        <!-- USUARIO -->

        <div class="flex items-center gap-3">


          <!-- AVATAR -->

          <div
            class="
                        flex
                        h-10
                        w-10
                        shrink-0
                        items-center
                        justify-center

                        rounded-full

                        bg-blue-600

                        text-sm
                        font-bold
                        text-white
                    ">

            <?= strtoupper(
              substr(
                htmlspecialchars($_SESSION['nombre']),
                0,
                1
              )
            ) ?>

          </div>


          <!-- DATOS -->

          <div class="min-w-0 flex-1">

            <p
              class="
                            truncate
                            text-sm
                            font-medium
                            text-white
                        ">

              <?= htmlspecialchars($_SESSION['nombre']) ?>

            </p>


            <p
              class="
                            truncate
                            text-xs
                            text-slate-400
                        ">

              <?= htmlspecialchars($_SESSION['correo']) ?>

            </p>

          </div>

        </div>



        <!-- LOGOUT -->

        <a
          href="<?= url('auth/logout') ?>"
          class="
                    mt-4
                    flex
                    items-center
                    gap-2

                    text-sm
                    font-medium
                    text-red-400

                    transition

                    hover:text-red-300
                ">


          <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            class="h-4 w-4">

            <path
              d="M10 17l5-5-5-5"
              stroke-linecap="round"
              stroke-linejoin="round" />

            <path
              d="M15 12H3"
              stroke-linecap="round" />

            <path
              d="M21 3v18"
              stroke-linecap="round" />

          </svg>


          <span>Cerrar sesión</span>

        </a>

      </div>


    </aside>



    <!-- =====================================================
         CONTENIDO PRINCIPAL
    ====================================================== -->

    <main
      class="
            min-w-0
            flex-1

            p-4
            pt-20

            sm:p-6
            sm:pt-20

            lg:p-8
            lg:pt-8
        ">


      <!-- =================================================
             HEADER DEL CONTENIDO
        ================================================== -->

      <div
        class="
                mb-6
                flex
                flex-col
                gap-3

                sm:flex-row
                sm:items-center
                sm:justify-between
            ">

        <div>

          <?php if (isset($tituloPagina)): ?>

            <h2
              class="
                            text-2xl
                            font-bold
                            text-slate-800
                        ">

              <?= htmlspecialchars($tituloPagina) ?>

            </h2>

          <?php endif; ?>

        </div>

      </div>