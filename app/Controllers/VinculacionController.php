<?php
/**
 * VinculacionController: gestión de vinculación de Pospago por archivo (.xlsx / .csv).
 * Estatus posibles: VINCULADA, DESVINCULADO. Se relaciona por la línea (numero_asignado).
 * Registra la fecha en que se gestionó y el usuario que cargó el archivo.
 * Solo participan trámites REALIZADOS y gestionados por Movistar.
 * Roles: ADMIN, CAPTURA y ENCARGADO.
 *   GET/POST vinculacion/index -> pestañas Pendientes / Gestionadas / Cargar archivo
 */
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
        if (!in_array($tab, ['pendientes', 'gestionadas', 'cargar'], true)) {
            $tab = 'pendientes';
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tab = 'cargar';   // subir / confirmar el archivo se ve en "Cargar archivo"
        }

        $data = ['vistaActual' => 'pospago-vinculacion', 'errores' => [], 'exito' => null, 'preview' => null, 'tab' => $tab];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        $data['contGestionadas'] = $this->vinculacionModel->contar('gestionadas');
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

    private function norm($v)
    {
        $v = mb_strtolower(trim((string) $v), 'UTF-8');
        return strtr($v, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }

    /** VINCULADA / DESVINCULADO / null */
    private function normalizarEstatus($v)
    {
        $n = strtoupper($this->norm($v));
        if ($n === '') {
            return null;
        }
        if (strpos($n, 'DESVINCUL') !== false) {
            return 'DESVINCULADO';
        }
        if (strpos($n, 'VINCUL') !== false) {
            return 'VINCULADA';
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
                return ['error' => 'No encontré las columnas "Línea" (número) y "Estatus" (VINCULADA / DESVINCULADO) en el encabezado.', 'preview' => null];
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
                $r['estado'] = 'ERROR'; $r['mensaje'] = 'Estatus inválido: debe decir VINCULADA o DESVINCULADO.';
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
                    } elseif (empty($sol['fecha_pago_movistar'])) {
                        $r['estado'] = 'ERROR'; $r['mensaje'] = 'Aún no está gestionada por Movistar (sin fecha de pago).';
                    } elseif (($sol['vinculacion'] ?? null) === $est) {
                        $r['estado'] = 'AVISO'; $r['mensaje'] = 'Ya estaba ' . $est . '; sin cambios.';
                    } else {
                        $r['importar'] = true;
                        if (!empty($sol['vinculacion'])) {
                            $r['estado'] = 'AVISO';
                            $r['mensaje'] = 'Cambiará de ' . $sol['vinculacion'] . ' a ' . $est . '.';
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
