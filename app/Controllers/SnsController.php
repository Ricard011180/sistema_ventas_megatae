<?php
/**
 * SnsController: gestión de la compañía telefónica (SNS) de Pospago.
 * Solo solicitudes Realizadas, gestionadas por Movistar y con vinculación. Roles: ENCARGADO, CAPTURA y ADMIN.
 *   GET  sns/index     -> listado
 *   POST sns/gestionar -> guarda la gestión (JSON), se llama al elegir en el selector
 */
class SnsController extends Controller
{
    private $modelo;

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'ENCARGADO']);
        date_default_timezone_set('America/Mexico_City');
        $this->modelo = $this->model('GestionSns');
    }

    public function index()
    {
        $filtros = [
            'buscar'  => trim($_GET['buscar'] ?? ''),
            'gestion' => $_GET['gestion'] ?? '',
        ];
        if ($filtros['gestion'] !== 'SIN' && !in_array($filtros['gestion'], GestionSns::OPCIONES, true)) {
            $filtros['gestion'] = '';
        }

        // El usuario ENCARGADO_01 solo ve las PENDIENTES (solicitudes sin compañía SNS asignada)
        $soloPendientes = ($_SESSION['rol'] ?? '') === 'ENCARGADO'
            && strcasecmp((string) ($_SESSION['correo'] ?? ''), 'ENCARGADO_01') === 0;
        if ($soloPendientes) {
            $filtros['gestion'] = 'SIN';
        }

        $porPag  = 15;
        $total   = $this->modelo->contar($filtros);
        $paginas = max(1, (int) ceil($total / $porPag));
        $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        $this->view('sns/index', [
            'vistaActual' => 'pospago-sns',
            'soloPendientes' => $soloPendientes,
            'filas'       => $this->modelo->getLista($filtros, $porPag, ($pagina - 1) * $porPag),
            'filtros'     => $filtros,
            'total'       => $total,
            'pagina'      => $pagina,
            'paginas'     => $paginas,
        ]);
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

        try {
            $this->procesarGestion();
        } catch (Throwable $e) {
            error_log('SnsController::gestionar: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'Error del servidor: ' . $e->getMessage()]);
        }
        exit;
    }

    private function procesarGestion()
    {
        $id      = (int) ($_POST['id'] ?? 0);
        $gestion = (string) ($_POST['gestion'] ?? '');

        if (!in_array($gestion, GestionSns::OPCIONES, true)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Compañía no válida.']);
            exit;
        }
        if (!$this->modelo->getElegible($id)) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'La solicitud no existe o aún no cumple el flujo (Realizada, gestión de Movistar y vinculación).']);
            exit;
        }

        $el = $this->modelo->getElegible($id);
        if (!empty($el['gestion_llamada'])) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'error' => 'Esta solicitud ya tiene gestión de llamada; la compañía ya no se puede cambiar.']);
            exit;
        }

        $nombre = trim((string) ($_SESSION['nombre'] ?? ''));
        $fecha  = $this->modelo->guardar($id, $gestion, $_SESSION['usuario_id'] ?? null, $nombre);
        if ($fecha === false) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'No se pudo guardar la compañía.']);
            exit;
        }

        echo json_encode([
            'ok'      => true,
            'gestion' => $gestion,
            'usuario' => $nombre,
            'fecha'   => date('d/m/Y H:i', strtotime($fecha)),
        ]);
        exit;
    }
}
