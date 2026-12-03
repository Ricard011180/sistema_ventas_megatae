<?php
/**
 * IccController: gestión de ICC de Pospago POR ARCHIVO (.xlsx / .csv).
 * Solo se asigna ICC a solicitudes que lo tienen vacío (icc = NULL); la lista muestra
 * lo que sigue pendiente. La línea del archivo se relaciona con el número asignado.
 * Roles: ADMIN, CAPTURA y ENCARGADO.
 *   GET/POST icc/index -> lista de pendientes + carga (previsualizar -> confirmar)
 */
require_once __DIR__ . '/../Core/SimpleSpreadsheetReader.php';

class IccController extends Controller
{
    private $modelo;

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'ENCARGADO']);
        date_default_timezone_set('America/Mexico_City');
        $this->modelo = $this->model('SolicitudPospago');
    }

    public function index()
    {
        $data = ['vistaActual' => 'pospago-carga', 'errores' => [], 'exito' => null, 'preview' => null];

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

        // Lista de solicitudes que siguen sin ICC (solo consulta)
        $buscar  = trim($_GET['buscar'] ?? '');
        $porPag  = 15;
        $total   = $this->modelo->contarSinIcc($buscar);
        $paginas = max(1, (int) ceil($total / $porPag));
        $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        $data += [
            'filas'   => $this->modelo->getSinIcc($buscar, $porPag, ($pagina - 1) * $porPag),
            'buscar'  => $buscar,
            'total'   => $total,
            'pagina'  => $pagina,
            'paginas' => $paginas,
        ];
        $this->view('icc/index', $data);
    }

    private function norm($v)
    {
        $v = mb_strtolower(trim((string) $v), 'UTF-8');
        return strtr($v, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }

    private function normalizarLinea($v)
    {
        $d = preg_replace('/\D/', '', (string) $v);
        if (strlen($d) === 12 && substr($d, 0, 2) === '52') {
            $d = substr($d, 2);
        }
        return strlen($d) === 10 ? $d : null;
    }

    /** ICC: 18 a 22 letras/números (Excel a veces lo trae con espacios o como número). */
    private function normalizarIcc($v)
    {
        $v = strtoupper(preg_replace('/[\s\-]/', '', (string) $v));
        if (preg_match('/^\d+(\.0+)?E\+?\d+$/i', $v)) {
            return null;   // Excel lo convirtió a notación científica: se perdieron dígitos
        }
        return preg_match('/^[0-9A-Z]{18,22}$/', $v) ? $v : null;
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
        $cLinea = $cIcc = null;
        $inicio = 0;
        foreach ($filas[0] as $i => $v) {
            $n = $this->norm($v);
            if ($cIcc === null && preg_match('/(icc|sim|iccid)/', $n)) $cIcc = $i;
            elseif ($cLinea === null && preg_match('/(linea|numero|telefono|celular|msisdn|^dn$)/', $n)) $cLinea = $i;
        }
        if ($cLinea !== null || $cIcc !== null) {
            $inicio = 1;
            if ($cLinea === null || $cIcc === null) {
                return ['error' => 'No encontré las columnas "Línea" (número) e "ICC" en el encabezado.', 'preview' => null];
            }
        } else {
            $cLinea = 0; $cIcc = 1;   // sin encabezado: A = línea, B = ICC
        }

        // ----- Analizar -----
        $analisis = [];
        $lineasVistas = [];
        $iccVistos = [];
        for ($i = $inicio; $i < count($filas); $i++) {
            $fila = $filas[$i];
            $linea = $this->normalizarLinea($fila[$cLinea] ?? '');
            $iccRaw = trim((string) ($fila[$cIcc] ?? ''));
            $icc = $this->normalizarIcc($iccRaw);

            $r = [
                'fila' => $i + 1,
                'linea' => $linea !== null ? $linea : trim((string) ($fila[$cLinea] ?? '')),
                'icc' => $icc, 'icc_txt' => $iccRaw,
                'estado' => 'OK', 'mensaje' => '', 'solicitud_id' => null, 'cliente' => '', 'importar' => false,
            ];

            if ($linea === null) {
                $r['estado'] = 'ERROR'; $r['mensaje'] = 'Número de línea inválido (deben ser 10 dígitos).';
            } elseif ($icc === null) {
                $r['estado'] = 'ERROR'; $r['mensaje'] = 'ICC inválido (18 a 22 letras o números; cuida que Excel no lo convierta a notación científica).';
            } else {
                $coinc = $this->modelo->getPorNumeroAsignado($linea);
                if (count($coinc) === 0) {
                    $r['estado'] = 'ERROR'; $r['mensaje'] = 'No coincide con ninguna solicitud.';
                } elseif (count($coinc) > 1) {
                    $ids = array_map(function ($c) { return sprintf('POS-%06d', $c['id']); }, $coinc);
                    $r['estado'] = 'ERROR'; $r['mensaje'] = 'La línea está en varias solicitudes (' . implode(', ', $ids) . '); corrígelo manualmente.';
                } else {
                    $sol = $coinc[0];
                    $r['solicitud_id'] = (int) $sol['id'];
                    $r['cliente'] = $sol['nombre_completo'];
                    if (!empty($sol['icc'])) {
                        $r['estado'] = 'AVISO'; $r['mensaje'] = 'Ya tiene ICC (' . $sol['icc'] . '); no se modifica.';
                    } elseif ($this->modelo->iccExiste($icc, $sol['id'])) {
                        $r['estado'] = 'ERROR'; $r['mensaje'] = 'Ese ICC ya está asignado a otra solicitud.';
                    } else {
                        $r['importar'] = true;
                    }
                }

                // Duplicados dentro del archivo (misma línea o mismo ICC)
                if ($r['importar'] || $r['estado'] === 'OK') {
                    if (isset($lineasVistas[$linea])) {
                        $r['estado'] = 'ERROR'; $r['importar'] = false;
                        $r['mensaje'] = 'Línea repetida en el archivo (fila ' . $lineasVistas[$linea] . ').';
                    } elseif (isset($iccVistos[$icc])) {
                        $r['estado'] = 'ERROR'; $r['importar'] = false;
                        $r['mensaje'] = 'ICC repetido en el archivo (fila ' . $iccVistos[$icc] . ').';
                    }
                }
                if ($r['importar']) {
                    $lineasVistas[$linea] = $i + 1;
                    $iccVistos[$icc] = $i + 1;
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
                $aplicar[] = ['id' => $r['solicitud_id'], 'icc' => $r['icc']];
            }
        }
        $token = bin2hex(random_bytes(16));
        $_SESSION['pospago_icc'] = ['token' => $token, 'filas' => $aplicar, 'archivo' => $f['name']];

        return ['error' => null, 'preview' => [
            'filas' => $analisis, 'cuenta' => $cuenta, 'token' => $token, 'archivo' => $f['name'],
        ]];
    }

    private function confirmar()
    {
        $carga = $_SESSION['pospago_icc'] ?? null;
        $token = (string) ($_POST['token'] ?? '');
        if (!$carga || !hash_equals($carga['token'], $token)) {
            return ['error' => 'La carga expiró o ya fue aplicada. Sube el archivo de nuevo.', 'mensaje' => null];
        }
        unset($_SESSION['pospago_icc']);   // evita aplicarla dos veces

        require_once __DIR__ . '/../Core/ControlSimExporter.php';
        $exp = new ControlSimExporter($this->modelo);
        $ok = 0; $omitidas = 0; $enviadas = 0; $fallidas = 0;
        foreach ($carga['filas'] as $f) {
            try {
                // Revalida al aplicar: sigue sin ICC y nadie más lo tomó
                if ($this->modelo->iccExiste($f['icc'], $f['id'])) { $omitidas++; continue; }
                if ($this->modelo->guardarIccSiVacio($f['id'], $f['icc'])) {
                    $ok++;
                    // Si el trámite ya estaba Realizada y esperaba el ICC, se envía a control_sim
                    // ... y si ya estaba enviado, se actualiza el ICC también en control_sim
                    $r = $exp->alCambiarIcc($f['id'], '', $f['icc']);
                    if (in_array($r['estado'], [ControlSimExporter::ENVIADO, ControlSimExporter::ACTUALIZADO], true)) { $enviadas++; }
                    elseif (in_array($r['estado'], [ControlSimExporter::ERROR, ControlSimExporter::SIN_FILA], true)) { $fallidas++; }
                } else { $omitidas++; }
            } catch (Throwable $e) {
                error_log('IccController::confirmar: ' . $e->getMessage());
                $omitidas++;
            }
        }
        $msg = "Carga aplicada: $ok solicitud(es) con ICC asignado.";
        if ($omitidas) {
            $msg .= " $omitidas se omitieron (ya tenían ICC o el ICC ya estaba en uso).";
        }
        if ($enviadas) {
            $msg .= " $enviadas trámite(s) Realizados se actualizaron en control_sim.";
        }
        if ($fallidas) {
            $msg .= " ATENCIÓN: $fallidas no se pudieron actualizar en control_sim (ICC guardado solo en el sistema; revisa el registro en control_sim).";
        }
        return ['error' => null, 'mensaje' => $msg];
    }
}
