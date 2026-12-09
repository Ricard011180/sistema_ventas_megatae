<?php
/**
 * LlamadasController: gestión de llamadas de Pospago.
 * Solo solicitudes Realizadas, con Movistar, vinculación y SNS gestionados y compañía SNS = MOVISTAR (el resto se queda en SNS).
 * Una vez gestionada, la solicitud queda bloqueada. Roles: ENCARGADO, CAPTURA y ADMIN.
 *   GET  llamadas/index     -> listado
 *   POST llamadas/gestionar -> guarda la gestión (JSON), se llama al elegir en el selector
 *   GET  llamadas/reportePago -> .xlsx de lo que se va a pagar (gestionado en el rango, por defecto ayer, con resultado ACTIVA)
 */
class LlamadasController extends Controller
{
    private $modelo;

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'ENCARGADO']);
        date_default_timezone_set('America/Mexico_City');
        $this->modelo = $this->model('GestionLlamada');
    }

    public function index()
    {
        $filtros = [
            'buscar'  => trim($_GET['buscar'] ?? ''),
            'gestion' => $_GET['gestion'] ?? '',
        ];
        if ($filtros['gestion'] !== 'SIN' && !in_array($filtros['gestion'], GestionLlamada::OPCIONES, true)) {
            $filtros['gestion'] = '';
        }

        $porPag  = 15;
        $total   = $this->modelo->contar($filtros);
        $paginas = max(1, (int) ceil($total / $porPag));
        $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        // Reporte de pago: por defecto, lo gestionado el día anterior
        list($pagoDesde, $pagoHasta) = $this->rangoPago();

        $this->view('llamadas/index', [
            'vistaActual' => 'pospago-llamadas',
            'soloLectura' => $this->esEncargadoUno(),
            'pagoDesde'   => $pagoDesde,
            'pagoHasta'   => $pagoHasta,
            'totalPago'   => $this->modelo->contarPago($pagoDesde, $pagoHasta),
            'filas'       => $this->modelo->getLista($filtros, $porPag, ($pagina - 1) * $porPag),
            'filtros'     => $filtros,
            'total'       => $total,
            'pagina'      => $pagina,
            'paginas'     => $paginas,
        ]);
    }

    /**
     * GET llamadas/reportePago&pago_desde=aaaa-mm-dd&pago_hasta=aaaa-mm-dd (por defecto ayer):
     * .xlsx con lo que se va a pagar, es decir, lo gestionado en llamadas en ese rango con resultado ACTIVA.
     *   Hoja 1: resumen por vendedor (planes, total de planes y comisión).
     *   Hoja 2: detalle de cada trámite.
     */
    public function reportePago()
    {
        require_once __DIR__ . '/../Core/SimpleXlsxWriter.php';
        list($desde, $hasta) = $this->rangoPago();
        $filas = $this->modelo->paraPago($desde, $hasta);
        $resumen = $this->modelo->resumenPagoPorVendedor($desde, $hasta);

        $E = SimpleXlsxWriter::ESTILO_ENCABEZADO;
        $T = function ($v, $est = null) {
            return ['valor' => (string) $v, 'tipo' => 'texto', 'estilo' => $est ?? SimpleXlsxWriter::ESTILO_CELDA];
        };
        $N = function ($v, $est = null) {
            return ['valor' => (float) $v, 'tipo' => 'numero', 'estilo' => $est ?? SimpleXlsxWriter::ESTILO_NUMERO];
        };
        $cols = ['ID', 'Vendedor', 'Cliente', 'CURP', 'Teléfono', 'Número asignado', 'No. orden', 'ICC', 'Plan',
                 'Precio', 'Comisión', 'Fecha creación', 'Fecha realizada', 'Estatus actual', 'Estatus pago',
                 'Vinculación', 'Fecha vinculación', 'Compañía SNS', 'Gestión de llamada', 'Gestionó', 'Fecha gestión llamada (pago)'];
        $d = [array_map(function ($c) use ($T, $E) { return $T($c, $E); }, $cols)];
        $totComision = 0;
        foreach ($filas as $f) {
            $totComision += (float) $f['plan_comision'];
            $d[] = [
                $T(sprintf('POS-%06d', $f['id']), SimpleXlsxWriter::ESTILO_NEGRITA),
                $T($f['asesor_nombre'], SimpleXlsxWriter::ESTILO_AZUL), $T($f['nombre_completo']), $T($f['curp']),
                $T($f['telefono_contacto']), $T($f['numero_asignado']), $T($f['numero_orden']), $T($f['icc']),
                $T($f['plan_nombre'], SimpleXlsxWriter::ESTILO_AZUL), $N($f['plan_precio']),
                $N($f['plan_comision'], SimpleXlsxWriter::ESTILO_NUMERO_VERDE),
                $T($f['fecha_creacion']), $T($f['fecha_realizada']), $T($f['estatus_actual']), $T($f['estatus_pago']),
                $T($f['gestion_vinculacion']), $T($f['gestion_fecha_vinculacion']), $T($f['compania_telefonica_sns']),
                $T(GestionLlamada::etiqueta($f['gestion_llamada'])), $T($f['usuario_gestion_llamada']),
                $T($f['fecha_gestion_llamada_pago']),
            ];
        }
        $tot = array_fill(0, count($cols), $T('', SimpleXlsxWriter::ESTILO_TOTAL));
        $tot[0] = $T('TOTAL: ' . count($filas), SimpleXlsxWriter::ESTILO_TOTAL);
        $tot[10] = $N($totComision, SimpleXlsxWriter::ESTILO_TOTAL_VERDE);
        $d[] = $tot;

        // ---- Hoja de resumen por vendedor
        $I = function ($v, $est = null) {
            return ['valor' => (int) $v, 'tipo' => 'numero', 'estilo' => $est ?? SimpleXlsxWriter::ESTILO_ENTERO];
        };
        $periodo = ($desde === $hasta)
            ? 'Gestionado el ' . date('d/m/Y', strtotime($desde))
            : 'Gestionado del ' . date('d/m/Y', strtotime($desde)) . ' al ' . date('d/m/Y', strtotime($hasta));
        $r = [
            [$T('Reporte de pago · ' . $periodo . ' · llamadas con resultado ACTIVA', SimpleXlsxWriter::ESTILO_NEGRITA)],
            [],
            [$T('Vendedor', $E), $T('Planes', $E), $T('ACTIVA CONTESTO', $E), $T('ACTIVA NO CONTESTO', $E),
             $T('Total de planes ($)', $E), $T('Comisión ($)', $E)],
        ];
        $tt = ['planes' => 0, 'ac' => 0, 'anc' => 0, 'total' => 0, 'comision' => 0];
        foreach ($resumen as $v) {
            $r[] = [$T($v['asesor_nombre'], SimpleXlsxWriter::ESTILO_AZUL), $I($v['planes']),
                    $I($v['activa_contesto']), $I($v['activa_no_contesto']),
                    $N($v['total_planes']), $N($v['comision'], SimpleXlsxWriter::ESTILO_NUMERO_VERDE)];
            $tt['planes'] += (int) $v['planes'];
            $tt['ac'] += (int) $v['activa_contesto'];
            $tt['anc'] += (int) $v['activa_no_contesto'];
            $tt['total'] += (float) $v['total_planes'];
            $tt['comision'] += (float) $v['comision'];
        }
        if (!$resumen) {
            $r[] = [$T('Sin trámites para pagar en este periodo.')];
        }
        $TE = SimpleXlsxWriter::ESTILO_TOTAL_ENTERO;
        $r[] = [$T('TOTAL', SimpleXlsxWriter::ESTILO_TOTAL), $I($tt['planes'], $TE), $I($tt['ac'], $TE), $I($tt['anc'], $TE),
                $N($tt['total'], SimpleXlsxWriter::ESTILO_TOTAL_NUMERO), $N($tt['comision'], SimpleXlsxWriter::ESTILO_TOTAL_VERDE)];

        $sufijo = ($desde === $hasta) ? $desde : $desde . '_al_' . $hasta;
        $xlsx = new SimpleXlsxWriter();
        $xlsx->agregarHoja('Resumen por vendedor', $r);
        $xlsx->agregarHoja('Detalle', $d);
        $xlsx->descargar('reporte_pago_llamadas_' . $sufijo . '.xlsx'); // manda headers y hace exit()
    }

    /**
     * Rango del reporte de pago (GET pago_desde / pago_hasta, aaaa-mm-dd). Por defecto, ayer.
     * Si solo viene una fecha, se usa ese día; si vienen al revés, se intercambian.
     */
    private function rangoPago()
    {
        $leer = function ($k) {
            $v = (string) ($_GET[$k] ?? '');
            $d = DateTime::createFromFormat('!Y-m-d', $v);
            return ($d && $d->format('Y-m-d') === $v) ? $v : '';
        };
        $desde = $leer('pago_desde');
        $hasta = $leer('pago_hasta');
        if ($desde === '' && $hasta === '') {
            $desde = $hasta = date('Y-m-d', strtotime('-1 day'));
        } elseif ($desde === '') {
            $desde = $hasta;
        } elseif ($hasta === '') {
            $hasta = $desde;
        }
        if ($desde > $hasta) {
            list($desde, $hasta) = [$hasta, $desde];
        }
        return [$desde, $hasta];
    }

    public function gestionar()
    {
        // Respuesta JSON limpia: descarta cualquier salida previa y no imprime avisos de PHP
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        ini_set('display_errors', '0');
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Método no permitido.']);
            exit;
        }
        // ENCARGADO_01 solo consulta el registro y descarga el reporte; no gestiona
        if ($this->esEncargadoUno()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Tu usuario solo puede consultar; no puede gestionar llamadas.']);
            exit;
        }

        try {
            $this->procesarGestion();
        } catch (Throwable $e) {
            error_log('LlamadasController::gestionar: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Error del servidor: ' . $e->getMessage()]);
        }
        exit;
    }

    private function procesarGestion()
    {
        $id      = (int) ($_POST['id'] ?? 0);
        $gestion = (string) ($_POST['gestion'] ?? '');

        if (!in_array($gestion, GestionLlamada::OPCIONES, true)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Gestión no válida.']);
            exit;
        }
        $elegible = $this->modelo->getElegible($id);
        if (!$elegible) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'La solicitud no existe, no ha pasado por Movistar, vinculación y SNS, o su compañía en SNS no es Movistar.']);
            exit;
        }
        if (!empty($elegible['gestion_llamada'])) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'Esta solicitud ya fue gestionada y no se puede modificar.']);
            exit;
        }

        $nombre = trim((string) ($_SESSION['nombre'] ?? ''));
        $fecha  = $this->modelo->guardar($id, $gestion, $_SESSION['usuario_id'] ?? null, $nombre);
        if ($fecha === false) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'No se pudo guardar la gestión.']);
            exit;
        }

        echo json_encode([
            'ok'      => true,
            'gestion' => $gestion,
            'etiqueta' => GestionLlamada::etiqueta($gestion),
            'usuario' => $nombre,
            'fecha'   => date('d/m/Y H:i', strtotime($fecha)),
        ]);
        exit;
    }
}
