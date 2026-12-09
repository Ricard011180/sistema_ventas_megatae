<?php
/**
 * VinculacionController: 2º filtro de validación de pago (Movistar -> Vinculación -> SNS -> Llamadas).
 * Estatus: VINCULADO / NO VINCULADO (columna gestion_vinculacion). Solo VINCULADO pasa a SNS.
 * Se relaciona por la línea (numero_asignado) y registra gestion_fecha_vinculacion y
 * gestion_usuario_vinculacion. Solo participan trámites que pasaron la Gestión de estatus
 * (MOVISTAR: ACTIVO + CORRIENTE; BAIT: ACTIVO).
 * Formas de gestionar:
 *   - Botón "Consultar vinculación" (solo MOVISTAR): recorre pendientes y NO VINCULADO consultando la API.
 *   - BAIT: manual, con el selector de cada fila (vinculacion/gestionarManual).
 *   - Archivo (.xlsx / .csv) como respaldo.
 * Roles: ADMIN, CAPTURA y ENCARGADO.
 *   GET/POST vinculacion/index        -> pestañas Pendientes / Gestionadas / Cargar archivo
 *   GET      vinculacion/porConsultar -> JSON con los trámites a consultar en la API
 *   POST     vinculacion/consultarApi -> consulta un trámite en la API y guarda el resultado (JSON)
 *   POST     vinculacion/gestionarManual -> BAIT: guarda VINCULADO / NO VINCULADO a mano (JSON)
 */
require_once __DIR__ . '/../Core/VinculacionApi.php';
require_once __DIR__ . '/../Core/FiltroEstatus.php';
require_once __DIR__ . '/../Core/SimpleSpreadsheetReader.php';

class VinculacionController extends Controller
{
    private $solicitudModel;
    private $vinculacionModel;

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'ENCARGADO']);
        date_default_timezone_set('America/Mexico_City');
        $this->solicitudModel = $this->model('SolicitudPospago');
        $this->vinculacionModel = $this->model('VinculacionGestion');
    }

    public function index()
    {
        $tab = $_GET['tab'] ?? 'pendientes';
        if (!in_array($tab, ['pendientes', 'no_vinculado', 'vinculado', 'cargar'], true)) {
            $tab = 'pendientes';
        }
        // ENCARGADO_01 solo consulta las PENDIENTES: no ve otras pestañas, no consulta la API ni carga archivos
        $soloPendientes = $this->esEncargadoUno();
        if ($soloPendientes) {
            $tab = 'pendientes';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tab = 'cargar';   // subir / confirmar el archivo se ve en "Cargar archivo"
        }

        $data = ['vistaActual' => 'pospago-vinculacion', 'errores' => [], 'exito' => null, 'preview' => null, 'tab' => $tab,
                 'soloPendientes' => $soloPendientes];
        $data['apiConfigurada'] = (new VinculacionApi())->configurada();
        $data['esAdmin'] = ($_SESSION['rol'] ?? '') === 'ADMIN';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$soloPendientes) {
            $accion = $_POST['accion'] ?? '';
            if ($accion === 'previsualizar') {
                $r = $this->previsualizar();
                if ($r['error']) {
                    $data['errores'][] = $r['error'];
                } else {
                    $data['preview'] = $r['preview'];
                }
            } elseif ($accion === 'confirmar') {
                $r = $this->confirmar();
                if ($r['error']) {
                    $data['errores'][] = $r['error'];
                } else {
                    $data['exito'] = $r['mensaje'];
                }
            }
        }

        $data['contPendientes']  = $this->vinculacionModel->contar('pendientes');
        $data['contNoVinculado'] = $this->vinculacionModel->contar('no_vinculado');
        $data['contVinculado']   = $this->vinculacionModel->contar('vinculado');
        $data['buscar'] = trim($_GET['buscar'] ?? '');
        if ($tab !== 'cargar') {
            $porPag  = 15;
            $total   = $this->vinculacionModel->contar($tab, $data['buscar']);
            $paginas = max(1, (int) ceil($total / $porPag));
            $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);
            $data['filas']   = $this->vinculacionModel->getLista($tab, $data['buscar'], $porPag, ($pagina - 1) * $porPag);
            $data['total']   = $total;
            $data['pagina']  = $pagina;
            $data['paginas'] = $paginas;
        }
        $this->view('pospago/vinculacion', $data);
    }

    // =========================================================
    // Consulta por API
    // =========================================================

    /** GET vinculacion/porConsultar: trámites pendientes y NO VINCULADO a revisar en la API. */
    public function porConsultar()
    {
        $this->json(function () {
            $api = new VinculacionApi();
            if (!$api->configurada()) {
                return [422, ['ok' => false, 'error' => 'La API no está configurada (app/config.php → VINCULACION_API: URL y API key).']];
            }
            $ids = array_map(function ($r) { return (int) $r['id']; }, $this->vinculacionModel->porConsultarApi());
            return [200, ['ok' => true, 'ids' => $ids]];
        });
    }

    /** POST vinculacion/consultarApi (id): consulta la línea en la API y guarda VINCULADO / NO VINCULADO. */
    public function consultarApi()
    {
        $this->json(function () {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return [405, ['ok' => false, 'error' => 'Método no permitido.']];
            }
            $sol = $this->vinculacionModel->elegibleApi((int) ($_POST['id'] ?? 0));
            if (!$sol) {
                return [404, ['ok' => false, 'error' => 'El trámite no existe, es BAIT (se vincula manual) o no pasó la Gestión de estatus.']];
            }
            $r = (new VinculacionApi())->consultar($sol['numero_asignado']);
            $base = ['id' => (int) $sol['id'], 'folio' => sprintf('POS-%06d', $sol['id']), 'linea' => $sol['numero_asignado'],
                     'cliente' => $sol['nombre_completo'], 'detalle' => $r['detalle']];
            if ($r['estado'] === VinculacionApi::ERROR) {
                return [200, $base + ['ok' => false, 'estado' => 'ERROR', 'cambio' => false]];
            }
            $cambio = ($sol['gestion_vinculacion'] ?? null) !== $r['estado'];
            if ($cambio) {
                $uid = (int) ($_SESSION['usuario_id'] ?? 0);
                $nombre = trim((string) ($_SESSION['nombre'] ?? ''));
                if (!$this->solicitudModel->actualizarVinculacion($sol['id'], $r['estado'], $uid, $nombre, 'API')) {
                    return [200, $base + ['ok' => false, 'estado' => 'ERROR', 'cambio' => false, 'detalle' => 'No se pudo guardar el resultado.']];
                }
            }
            return [200, $base + ['ok' => true, 'estado' => $r['estado'], 'cambio' => $cambio]];
        });
    }

    /**
     * POST vinculacion/gestionarManual (id, valor): BAIT no se consulta en la API; se marca a mano
     * VINCULADO / NO VINCULADO. Queda en el historial con archivo = 'MANUAL'.
     */
    public function gestionarManual()
    {
        $this->json(function () {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return [405, ['ok' => false, 'error' => 'Método no permitido.']];
            }
            $valor = (string) ($_POST['valor'] ?? '');
            if (!in_array($valor, ['VINCULADO', 'NO VINCULADO'], true)) {
                return [422, ['ok' => false, 'error' => 'Elige VINCULADO o NO VINCULADO.']];
            }
            $sol = $this->vinculacionModel->elegibleManual((int) ($_POST['id'] ?? 0));
            if (!$sol) {
                return [404, ['ok' => false, 'error' => 'El trámite no existe, no es BAIT o no pasó la Gestión de estatus.']];
            }
            if (($sol['gestion_vinculacion'] ?? null) === $valor) {
                return [200, ['ok' => true, 'cambio' => false, 'estado' => $valor]];
            }
            $uid = (int) ($_SESSION['usuario_id'] ?? 0);
            $nombre = trim((string) ($_SESSION['nombre'] ?? ''));
            if (!$this->solicitudModel->actualizarVinculacion($sol['id'], $valor, $uid, $nombre, 'MANUAL')) {
                return [500, ['ok' => false, 'error' => 'No se pudo guardar la vinculación.']];
            }
            return [200, ['ok' => true, 'cambio' => true, 'estado' => $valor]];
        });
    }

    /** Respuesta JSON limpia. $fn devuelve [codigo_http, datos]. */
    private function json(callable $fn)
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        ini_set('display_errors', '0');
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        try {
            list($codigo, $datos) = $this->esEncargadoUno()
                ? [403, ['ok' => false, 'error' => 'Tu usuario solo puede consultar las pendientes.']]
                : $fn();
        } catch (Throwable $e) {
            error_log('VinculacionController: ' . $e->getMessage());
            $codigo = 500;
            $datos = ['ok' => false, 'error' => 'Error del servidor: ' . $e->getMessage()];
        }
        http_response_code($codigo);
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function norm($v)
    {
        $v = mb_strtolower(trim((string) $v), 'UTF-8');
        return strtr($v, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }

    /** VINCULADO / NO VINCULADO / null. Acepta también VINCULADA y DESVINCULADO. */
    private function normalizarEstatus($v)
    {
        $n = preg_replace('/[\s_]+/', ' ', strtoupper($this->norm($v)));
        if ($n === '') {
            return null;
        }
        if (strpos($n, 'DESVINCUL') !== false || preg_match('/^NO\s*VINCUL/', $n)) {
            return 'NO VINCULADO';
        }
        if (strpos($n, 'VINCUL') !== false) {
            return 'VINCULADO';
        }
        return null;
    }

    private function normalizarLinea($v)
    {
        $d = preg_replace('/\D/', '', (string) $v);
        if (strlen($d) === 12 && substr($d, 0, 2) === '52') {
            $d = substr($d, 2);
        }
        return strlen($d) === 10 ? $d : null;
    }

    private function previsualizar()
    {
        $f = $_FILES['archivo'] ?? null;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return ['error' => 'Selecciona el archivo.', 'preview' => null];
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'No se pudo recibir el archivo.', 'preview' => null];
        }
        if ($f['size'] > 5 * 1024 * 1024) {
            return ['error' => 'El archivo pesa más de 5 MB.', 'preview' => null];
        }

        try {
            $filas = SimpleSpreadsheetReader::leer($f['tmp_name'], $f['name']);
        } catch (RuntimeException $ex) {
            return ['error' => $ex->getMessage(), 'preview' => null];
        }
        if (!$filas) {
            return ['error' => 'El archivo no tiene datos.', 'preview' => null];
        }

        // ----- Encabezados -----
        $cLinea = $cEst = null;
        $inicio = 0;
        foreach ($filas[0] as $i => $v) {
            $n = $this->norm($v);
            if ($cLinea === null && preg_match('/(linea|numero|telefono|celular|msisdn|^dn$)/', $n)) $cLinea = $i;
            elseif ($cEst === null && preg_match('/(vincul|estatus|estado|gestion|status)/', $n)) $cEst = $i;
        }
        if ($cLinea !== null || $cEst !== null) {
            $inicio = 1;
            if ($cLinea === null || $cEst === null) {
                return ['error' => 'No encontré las columnas "Línea" (número) y "Estatus" (VINCULADO / NO VINCULADO) en el encabezado.', 'preview' => null];
            }
        } else {
            $cLinea = 0; $cEst = 1;   // sin encabezado: A = línea, B = estatus
        }

        // ----- Analizar -----
        $analisis = [];
        $vistas = [];
        for ($i = $inicio; $i < count($filas); $i++) {
            $fila = $filas[$i];
            $linea = $this->normalizarLinea($fila[$cLinea] ?? '');
            $estRaw = trim((string) ($fila[$cEst] ?? ''));
            $est = $this->normalizarEstatus($estRaw);

            $r = [
                'fila' => $i + 1,
                'linea' => $linea !== null ? $linea : trim((string) ($fila[$cLinea] ?? '')),
                'estatus' => $est, 'estatus_txt' => $estRaw,
                'estado' => 'OK', 'mensaje' => '', 'solicitud_id' => null, 'cliente' => '', 'importar' => false,
            ];

            if ($linea === null) {
                $r['estado'] = 'ERROR'; $r['mensaje'] = 'Número de línea inválido (deben ser 10 dígitos).';
            } elseif ($est === null) {
                $r['estado'] = 'ERROR'; $r['mensaje'] = 'Estatus inválido: debe decir VINCULADO o NO VINCULADO.';
            } else {
                $coinc = $this->vinculacionModel->porLinea($linea);
                if (count($coinc) === 0) {
                    $r['estado'] = 'ERROR'; $r['mensaje'] = 'No coincide con ninguna solicitud.';
                } elseif (count($coinc) > 1) {
                    $ids = array_map(function ($c) { return sprintf('POS-%06d', $c['id']); }, $coinc);
                    $r['estado'] = 'ERROR'; $r['mensaje'] = 'La línea está en varias solicitudes (' . implode(', ', $ids) . '); corrígelo manualmente.';
                } else {
                    $sol = $coinc[0];
                    $r['solicitud_id'] = (int) $sol['id'];
                    $r['cliente'] = $sol['nombre_completo'];
                    if ($sol['estado'] !== 'REALIZADA') {
                        $r['estado'] = 'ERROR'; $r['mensaje'] = 'La solicitud aún no está Realizada.';
                    } elseif (!FiltroEstatus::pasa($sol['compania_original'] ?? 'MOVISTAR', $sol['estatus_actual'] ?? '', $sol['estatus_pago'] ?? '')) {
                        $r['estado'] = 'ERROR';
                        $r['mensaje'] = 'Aún no pasa la Gestión de estatus (requiere ' . FiltroEstatus::regla($sol['compania_original'] ?? 'MOVISTAR') . ').';
                    } elseif (($sol['gestion_vinculacion'] ?? null) === $est) {
                        $r['estado'] = 'AVISO'; $r['mensaje'] = 'Ya estaba ' . $est . '; sin cambios.';
                    } else {
                        $r['importar'] = true;
                        if (!empty($sol['gestion_vinculacion'])) {
                            $r['estado'] = 'AVISO';
                            $r['mensaje'] = 'Cambiará de ' . $sol['gestion_vinculacion'] . ' a ' . $est . '.';
                        }
                    }
                }

                if (isset($vistas[$linea])) {
                    $p = &$analisis[$vistas[$linea]];
                    if ($p['estatus'] === $est) {
                        $r['estado'] = 'AVISO'; $r['importar'] = false;
                        $r['mensaje'] = 'Duplicada en el archivo (idéntica a la fila ' . $p['fila'] . '); se ignora.';
                    } else {
                        $r['estado'] = 'ERROR'; $r['importar'] = false;
                        $r['mensaje'] = 'Duplicada con estatus distinto a la fila ' . $p['fila'] . '.';
                        if ($p['importar']) {
                            $p['estado'] = 'ERROR'; $p['importar'] = false;
                            $p['mensaje'] = 'Duplicada con estatus distinto (fila ' . ($i + 1) . ').';
                        }
                    }
                    unset($p);
                } else {
                    $vistas[$linea] = count($analisis);
                }
            }
            $analisis[] = $r;
        }

        if (!$analisis) {
            return ['error' => 'El archivo no tiene filas de datos debajo del encabezado.', 'preview' => null];
        }

        $aplicar = [];
        $cuenta = ['total' => count($analisis), 'importar' => 0, 'avisos' => 0, 'errores' => 0];
        foreach ($analisis as $r) {
            if ($r['estado'] === 'ERROR') $cuenta['errores']++;
            if ($r['estado'] === 'AVISO') $cuenta['avisos']++;
            if ($r['importar']) {
                $cuenta['importar']++;
                $aplicar[] = ['id' => $r['solicitud_id'], 'estatus' => $r['estatus']];
            }
        }
        $token = bin2hex(random_bytes(16));
        $_SESSION['pospago_vinculacion'] = ['token' => $token, 'filas' => $aplicar, 'archivo' => $f['name']];

        return ['error' => null, 'preview' => [
            'filas' => $analisis, 'cuenta' => $cuenta, 'token' => $token, 'archivo' => $f['name'],
        ]];
    }

    private function confirmar()
    {
        $carga = $_SESSION['pospago_vinculacion'] ?? null;
        $token = (string) ($_POST['token'] ?? '');
        if (!$carga || !hash_equals($carga['token'], $token)) {
            return ['error' => 'La carga expiró o ya fue aplicada. Sube el archivo de nuevo.', 'mensaje' => null];
        }
        unset($_SESSION['pospago_vinculacion']);   // evita aplicarla dos veces

        $uid = (int) ($_SESSION['usuario_id'] ?? 0);
        $nombre = trim((string) ($_SESSION['nombre'] ?? ''));
        $ok = 0;
        foreach ($carga['filas'] as $f) {
            if ($this->solicitudModel->actualizarVinculacion($f['id'], $f['estatus'], $uid, $nombre, $carga['archivo'])) {
                $ok++;
            }
        }
        return ['error' => null, 'mensaje' => "Carga aplicada: $ok solicitud(es) actualizada(s). Quedó registrada la fecha y el usuario que gestionó."];
    }
}
