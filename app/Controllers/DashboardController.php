<?php
/**
 * DashboardController
 * index() detecta el rol del usuario en sesión y muestra su panel.
 * Cada rol tiene también su propio método/vista por si se quiere
 * enlazar directamente (protegido con requireRole).
 *
 * La gestión de usuarios (tabla + alta) vive aparte, en UsuarioController.
 */
class DashboardController extends Controller
{
    private $usuarioModel;
    private $chipEsimModel;
    private $ofertaModel;
    private $solicitudPospagoModel;

    public function __construct()
    {
        $this->requireLogin();
        $this->usuarioModel = $this->model('Usuario');
        $this->chipEsimModel = $this->model('ChipEsim');
        $this->ofertaModel = $this->model('Oferta');
        $this->solicitudPospagoModel = $this->model('SolicitudPospago');
    }

    // Resumen de Pospago (trámites realizados por vendedor, con filtro de fechas)
    // para los paneles de ADMIN y ENCARGADO.
    private function datosPospago()
    {
        $ok = function ($v) {
            $v = trim((string) $v);
            $d = DateTime::createFromFormat('Y-m-d', $v);
            return ($d && $d->format('Y-m-d') === $v) ? $v : '';
        };
        $desde = $ok($_GET['desde'] ?? '');
        $hasta = $ok($_GET['hasta'] ?? '');
        if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
            list($desde, $hasta) = [$hasta, $desde];
        }
        // Filtro por vendedor (asesor_id): la lista sale de los vendedores con trámites en el periodo
        $filas = $this->solicitudPospagoModel->resumenPorVendedor($desde, $hasta);
        $vendedores = [];
        foreach ($filas as $r) {
            $vendedores[(string) $r['asesor_id']] = $r['asesor_nombre'];
        }
        asort($vendedores, SORT_NATURAL | SORT_FLAG_CASE);
        $vendedor = trim((string) ($_GET['vendedor'] ?? ''));
        if (!isset($vendedores[$vendedor])) {
            $vendedor = '';   // sin trámites en el periodo elegido: se muestran todos
        }
        if ($vendedor !== '') {
            $filas = array_values(array_filter($filas, function ($r) use ($vendedor) {
                return (string) $r['asesor_id'] === $vendedor;
            }));
        }
        return [
            'pospagoFilas'      => $filas,
            'pospagoVendedores' => $vendedores,
            'pospagoFiltros'    => ['desde' => $desde, 'hasta' => $hasta, 'vendedor' => $vendedor],
        ];
    }

    // Resumen de eSIM (pendientes, exitosas y rechazadas por vendedor) con su propio
    // filtro de fechas (e_desde / e_hasta, por fecha de venta) para ADMIN y ENCARGADO.
    private function datosEsim()
    {
        $ok = function ($v) {
            $v = trim((string) $v);
            $d = DateTime::createFromFormat('Y-m-d', $v);
            return ($d && $d->format('Y-m-d') === $v) ? $v : '';
        };
        $desde = $ok($_GET['e_desde'] ?? '');
        $hasta = $ok($_GET['e_hasta'] ?? '');
        if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
            list($desde, $hasta) = [$hasta, $desde];
        }
        // Filtro por vendedor (nombre del asesor): la lista sale de los vendedores con ventas en el periodo
        $filas = $this->model('ReportePospago')->esimPorVendedor($desde, $hasta);
        $vendedores = array_column($filas, 'asesor');
        natcasesort($vendedores);
        $vendedor = trim((string) ($_GET['e_vendedor'] ?? ''));
        if (!in_array($vendedor, $vendedores, true)) {
            $vendedor = '';   // sin ventas en el periodo elegido: se muestran todos
        }
        if ($vendedor !== '') {
            $filas = array_values(array_filter($filas, function ($r) use ($vendedor) {
                return (string) $r['asesor'] === $vendedor;
            }));
        }
        return [
            'esimFilas'      => $filas,
            'esimVendedores' => array_values($vendedores),
            'esimFiltros'    => ['desde' => $desde, 'hasta' => $hasta, 'vendedor' => $vendedor],
        ];
    }

    // /dashboard/index -> reparte según el rol
    public function index()
    {
        switch ($_SESSION['rol']) {
            case 'ADMIN':
                return $this->admin();
            case 'ENCARGADO':
                return $this->encargado();
            case 'ACTIVACION':
                return $this->activacion();
            case 'CAPTURA':
                return $this->captura();
            case 'VENDEDOR':
                return $this->vendedor();
            case 'MEGATAE':
                return $this->megatae();
            default:
                $this->redirect('auth/logout');
        }
    }

    // Panel/dashboard de ADMIN: resumen general del sistema
    public function admin()
    {
        $this->requireRole(['ADMIN']);

        $usuarios = $this->usuarioModel->getAll();
        $chips = $this->chipEsimModel->getAll();

        $chipsPorEstatus = ['DISPONIBLE' => 0, 'PENDIENTE' => 0, 'EXITOSO' => 0, 'RECHAZADO' => 0];
        foreach ($chips as $c) {
            // POR_VALIDAR se cuenta junto con Pendientes en el resumen
            $clave = ($c['estatus'] === 'POR_VALIDAR') ? 'PENDIENTE' : $c['estatus'];
            if (isset($chipsPorEstatus[$clave])) {
                $chipsPorEstatus[$clave]++;
            }
        }

        $data = [
            'vistaActual'      => 'panel',
            'totalUsuarios'    => count($usuarios),
            'totalChips'       => count($chips),
            'chipsPorEstatus'  => $chipsPorEstatus,
            'ultimosUsuarios'  => array_slice($usuarios, 0, 5),
        ] + $this->datosEsim() + $this->datosPospago();

        $this->view('dashboard/admin', $data);
    }

    // Panel ENCARGADO
    public function encargado()
    {
        $this->requireRole(['ADMIN', 'ENCARGADO']);
        $this->view('dashboard/encargado', ['vistaActual' => 'panel'] + $this->datosEsim() + $this->datosPospago());
    }

    // Panel ACTIVACION: stock disponible agrupado por compañía/producto/precio
    public function activacion()
    {
        $this->requireRole(['ADMIN', 'ACTIVACION']);

        $stock = $this->chipEsimModel->getStockDisponiblePorCompaniaProductoPrecio();

        $totalDisponible = 0;
        foreach ($stock as $fila) {
            $totalDisponible += (int) $fila['cantidad'];
        }

        $data = [
            'vistaActual'     => 'panel',
            'stock'           => $stock,
            'totalDisponible' => $totalDisponible,
        ];

        $this->view('dashboard/activacion', $data);
    }

    // Panel MEGATAE: la validación de comprobantes ya no existe; solo un aviso.
    public function megatae()
    {
        $this->requireRole(['ADMIN', 'MEGATAE']);
        $this->view('dashboard/megatae', ['vistaActual' => 'panel']);
    }

    // Panel CAPTURA
    public function captura()
    {
        $this->requireRole(['ADMIN', 'CAPTURA']);
        $this->view('dashboard/captura', ['vistaActual' => 'panel']);
    }

    // Panel VENDEDOR: pestañas Hoy / Pendientes / Exitosas / Rechazadas,
    // más las ofertas comerciales activas que suba ENCARGADO.
    public function vendedor()
    {
        $this->requireRole(['ADMIN', 'VENDEDOR']);

        $nombreVendedor = $_SESSION['nombre'];

        $tabsValidas = ['hoy', 'pendiente', 'exitoso', 'rechazado'];
        $tab = $_GET['tab'] ?? 'hoy';
        if (!in_array($tab, $tabsValidas, true)) {
            $tab = 'hoy';
        }

        // Los contadores de arriba siempre reflejan el día de hoy,
        // sin importar qué pestaña esté viendo.
        $ventasHoy = $this->chipEsimModel->getVentasHoyPorAsesor($nombreVendedor);

        $totales = ['total' => 0, 'pendiente' => 0, 'exitoso' => 0, 'rechazado' => 0, 'utilidad' => 0];
        foreach ($ventasHoy as $venta) {
            $totales['total']++;
            $totales['utilidad'] += (float) $venta['comision'];
            switch ($venta['estatus']) {
                case 'POR_VALIDAR':
                case 'PENDIENTE':
                    $totales['pendiente']++;
                    break;
                case 'EXITOSO':
                    $totales['exitoso']++;
                    break;
                case 'RECHAZADO':
                    $totales['rechazado']++;
                    break;
            }
        }

        // La pestaña "Hoy" muestra ventasHoy (cualquier estatus, de hoy).
        // Las otras muestran TODO su historial en ese estatus (no solo hoy).
        if ($tab === 'hoy') {
            $chips = $ventasHoy;
        } else {
            $mapaEstatus = ['pendiente' => 'PENDIENTE', 'exitoso' => 'EXITOSO', 'rechazado' => 'RECHAZADO'];
            $chips = $this->chipEsimModel->getByAsesorYEstatus($nombreVendedor, $mapaEstatus[$tab]);
        }

        $data = [
            'vistaActual' => 'panel',
            'tab'         => $tab,
            'chips'       => $chips,
            'totales'     => $totales,
            'ofertas'     => $this->ofertaModel->getActivas(),
        ];

        $this->view('dashboard/vendedor', $data);
    }
}
