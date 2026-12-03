<?php
/**
 * LlamadasController: gestión de llamadas de Pospago.
 * Solo solicitudes Realizadas, con Movistar, vinculación y SNS gestionados y compañía SNS = MOVISTAR (el resto se queda en SNS).
 * Una vez gestionada, la solicitud queda bloqueada. Roles: ENCARGADO, CAPTURA y ADMIN.
 *   GET  llamadas/index     -> listado
 *   POST llamadas/gestionar -> guarda la gestión (JSON), se llama al elegir en el selector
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

        $this->view('llamadas/index', [
            'vistaActual' => 'pospago-llamadas',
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
