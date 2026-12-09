<?php
/**
 * PospagoController
 *  VENDEDOR / ADMIN : nuevo (formulario), cp (proxy Postali)
 *  VENDEDOR         : misSolicitudes, subirComprobante
 *  CAPTURA / ADMIN  : solicitudes (listado), ine (visor privado), movistar (carga de Excel)
 *  Todos los anteriores (el vendedor solo en lo suyo): detalle, comprobante (visor privado)
 */
require_once __DIR__ . '/../Core/CloudinaryUploader.php';
require_once __DIR__ . '/../Core/SimpleSpreadsheetReader.php';
require_once __DIR__ . '/../Core/FiltroEstatus.php';

class PospagoController extends Controller
{
    private $solicitudModel;
    private $planModel;
    private $movistarModel;

    public function __construct()
    {
        $this->requireLogin();
        date_default_timezone_set('America/Mexico_City');
        $this->solicitudModel = $this->model('SolicitudPospago');
        $this->planModel      = $this->model('PlanPospago');
        $this->movistarModel  = $this->model('MovistarGestion');
    }

    // =========================================================
    // VENDEDOR: formulario de nueva solicitud
    // =========================================================
    public function nuevo()
    {
        $this->requireRole(['ADMIN', 'VENDEDOR']);

        $errores = [];
        $old     = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $_POST;
            $resultado = $this->procesarGuardado();
            if ($resultado['ok']) {
                $_SESSION['pospago_resumen'] = $resultado['resumen'];
                $this->redirect('pospago/nuevo');
            }
            $errores = $resultado['errores'];
        }

        // El resumen (modal) se muestra una sola vez tras guardar
        $resumen = $_SESSION['pospago_resumen'] ?? null;
        unset($_SESSION['pospago_resumen']);

        $this->view('pospago/nuevo', [
            'vistaActual' => 'pospago-nuevo',
            'vendedores'  => $this->solicitudModel->getVendedores(),
            'planes'      => $this->planModel->getActivos(),
            'errores'     => $errores,
            'old'         => $old,
            'resumen'     => $resumen,
        ]);
    }

    // GET pospago/cp/{codigo} -> JSON {estado, municipio, colonias[]} (consulta Postali desde el servidor)
    public function cp($codigo = '')
    {
        $this->requireRole(['ADMIN', 'VENDEDOR']);
        header('Content-Type: application/json; charset=utf-8');

        $codigo = preg_replace('/\D/', '', (string) $codigo);
        if (strlen($codigo) < 4 || strlen($codigo) > 5) {
            http_response_code(422);
            echo json_encode(['error' => 'Código postal inválido']);
            exit;
        }
        $codigo = str_pad($codigo, 5, '0', STR_PAD_LEFT);

        $ch = curl_init('https://postali.app/api/v1/mx/cp/' . $codigo);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $raw  = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $json = ($raw !== false) ? json_decode($raw, true) : null;
        if ($http !== 200 || !is_array($json)) {
            http_response_code($http === 404 ? 404 : 502);
            echo json_encode(['error' => 'No se encontró información para ese CP']);
            exit;
        }

        $d = isset($json['data']) && is_array($json['data']) ? $json['data'] : $json;

        $colonias = [];
        foreach (($d['asentamientos'] ?? []) as $a) {
            $nombre = is_array($a) ? ($a['nombre'] ?? '') : (string) $a;
            if ($nombre !== '') {
                $colonias[] = $nombre;
            }
        }

        echo json_encode([
            'cp'        => $codigo,
            'estado'    => $d['estado'] ?? '',
            'municipio' => $d['municipio'] ?? '',
            'colonias'  => array_values(array_unique($colonias)),
        ]);
        exit;
    }

    // =========================================================
    // VENDEDOR: sus solicitudes
    // =========================================================
    public function misSolicitudes()
    {
        $this->requireRole(['VENDEDOR']);

        $filtros = [
            'buscar'    => trim($_GET['buscar'] ?? ''),
            'estado'    => $_GET['estado'] ?? '',
            'asesor_id' => (int) $_SESSION['usuario_id'],   // siempre solo las suyas
        ];
        // Tres pestañas: Revisión (por defecto), Realizadas y Rechazadas
        if (!in_array($filtros['estado'], ['REVISION', 'REALIZADA', 'RECHAZADA'], true)) {
            $filtros['estado'] = 'REVISION';
        }
        $lista = $this->paginar($filtros);

        $this->view('pospago/vendedor_solicitudes', [
            'vistaActual' => 'pospago-mis',
            'solicitudes' => $lista['filas'],
            'filtros'     => $filtros,
            'pagina'      => $lista['pagina'],
            'paginas'     => $lista['paginas'],
            'total'       => $lista['total'],
            'conteos'     => $this->solicitudModel->contarPorEstado($_SESSION['usuario_id']),
            'flash'       => $this->tomarFlash(),
        ]);
    }

    // POST pospago/subirComprobante/{id}
    public function subirComprobante($id = 0)
    {
        $this->requireRole(['ADMIN', 'VENDEDOR']);
        $id = (int) $id;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('pospago/detalle/' . $id);
        }

        $s = $this->solicitudPermitida($id);   // redirige si no es suya
        if ($s['estado'] === 'RECHAZADA' && $s['motivo_rechazo'] === 'LISTA_NEGRA') {
            $this->flash('error', 'La solicitud fue rechazada por lista negra; no admite comprobante.');
            $this->redirect('pospago/detalle/' . $id);
        }
        // El comprobante se carga UNA sola vez: solo si sigue Pendiente.
        if ($s['comprobante_estado'] !== 'PENDIENTE' || !empty($s['comprobante_public_id'])) {
            $this->flash('error', 'El comprobante ya fue recibido; solo se puede cargar una vez.');
            $this->redirect('pospago/detalle/' . $id);
        }

        $errores = [];
        $tmp = $this->validarImagen('comprobante', 'comprobante de pago', $errores, true);
        if ($errores) {
            $this->flash('error', implode(' ', $errores));
            $this->redirect('pospago/detalle/' . $id);
        }

        try {
            $cloud = new CloudinaryUploader();
            $img   = $cloud->subirImagenPrivada($tmp, 'comprobantes_pospago');
        } catch (RuntimeException $e) {
            $this->flash('error', 'No se pudo subir el comprobante: ' . $e->getMessage());
            $this->redirect('pospago/detalle/' . $id);
        }

        $asesorFiltro = ($_SESSION['rol'] === 'VENDEDOR') ? (int) $_SESSION['usuario_id'] : null;

        if (!$this->solicitudModel->guardarComprobante($id, $img, $asesorFiltro)) {
            $cloud->eliminar($img['public_id']);
            $this->flash('error', 'No se pudo guardar el comprobante. Intenta de nuevo.');
            $this->redirect('pospago/detalle/' . $id);
        }

        $this->flash('ok', 'Comprobante recibido correctamente.');
        $this->redirect('pospago/detalle/' . $id);
    }

    // =========================================================
    // VENDEDOR: seguimiento del primer pago (recordatorio por WhatsApp)
    //   Pasados SolicitudPospago::DIAS_SEGUIMIENTO días de la fecha de creación
    //   de una solicitud REALIZADA, el vendedor confirma el aviso ("Enterado")
    //   y sube la captura de la conversación como evidencia.
    // =========================================================

    // GET pospago/seguimiento  (?tab=pendientes|completados &buscar= ; ADMIN: &asesor= &confirmacion=)
    //   VENDEDOR: solo los suyos, envía WhatsApp y adjunta la captura.
    //   ADMIN   : los de todos los vendedores, solo consulta.
    public function seguimiento()
    {
        $this->requireRole(['VENDEDOR', 'ADMIN']);

        $esAdmin = $_SESSION['rol'] === 'ADMIN';
        $asesor  = $esAdmin ? (int) ($_GET['asesor'] ?? 0) : (int) $_SESSION['usuario_id'];
        $tab     = ($_GET['tab'] ?? '') === 'completados' ? 'completados' : 'pendientes';
        $buscar  = trim($_GET['buscar'] ?? '');
        $conf    = $esAdmin && $tab === 'pendientes' && in_array($_GET['confirmacion'] ?? '', ['sin_confirmar', 'confirmado'], true)
                 ? $_GET['confirmacion'] : '';

        $porPag  = 10;
        $total   = $this->solicitudModel->contarSeguimiento($asesor, $tab, $buscar, $conf);
        $paginas = max(1, (int) ceil($total / $porPag));
        $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        $qs = '&tab=' . $tab
            . ($buscar !== '' ? '&buscar=' . urlencode($buscar) : '')
            . ($esAdmin && $asesor > 0 ? '&asesor=' . $asesor : '')
            . ($conf !== '' ? '&confirmacion=' . $conf : '');

        $this->view('pospago/seguimiento', [
            'vistaActual' => 'pospago-seguimiento',
            'esAdmin'     => $esAdmin,
            'tab'         => $tab,
            'buscar'      => $buscar,
            'asesorSel'   => $esAdmin ? $asesor : 0,
            'confirmacion'=> $conf,
            'vendedores'  => $esAdmin ? $this->solicitudModel->getVendedores() : [],
            'filas'       => $this->solicitudModel->getSeguimiento($asesor, $tab, $buscar, $porPag, ($pagina - 1) * $porPag, $conf),
            'conteos'     => [
                'pendientes'  => $this->solicitudModel->contarSeguimiento($asesor, 'pendientes'),
                'completados' => $this->solicitudModel->contarSeguimiento($asesor, 'completados'),
            ],
            'pg'          => [
                'pagina'  => $pagina,
                'paginas' => $paginas,
                'total'   => $total,
                'por'     => $porPag,
                'base'    => url('pospago/seguimiento') . $qs,
            ],
            'diasSeguimiento' => SolicitudPospago::DIAS_SEGUIMIENTO,
            'flash'       => $this->tomarFlash(),
        ]);
    }

    // POST pospago/seguimientoEnterado  (ids[]): botón "Enterado" del aviso obligatorio
    public function seguimientoEnterado()
    {
        $this->requireRole(['VENDEDOR']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('pospago/seguimiento');
        }

        $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : [];
        $n = $this->solicitudModel->marcarSeguimientoEnterado((int) $_SESSION['usuario_id'], $ids);

        if ($n > 0) {
            $this->flash('ok', 'Aviso confirmado. Envía el recordatorio por WhatsApp a cada cliente y adjunta la captura de la conversación.');
        }
        $this->redirect('pospago/seguimiento');
    }

    // POST pospago/subirSeguimiento/{id}: captura de la conversación de WhatsApp
    public function subirSeguimiento($id = 0)
    {
        $this->requireRole(['VENDEDOR']);
        $id = (int) $id;
        $volver = 'pospago/seguimiento' . (!empty($_POST['volver_q']) ? '&buscar=' . urlencode((string) $_POST['volver_q']) : '');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('pospago/seguimiento');
        }

        $s = $this->solicitudModel->getById($id);
        if (!$s || (int) $s['asesor_id'] !== (int) $_SESSION['usuario_id']) {
            $this->redirect('pospago/seguimiento');
        }
        if (!empty($s['seguimiento_public_id'])) {
            $this->flash('error', 'La evidencia de seguimiento de ' . sprintf('POS-%06d', $id) . ' ya fue cargada.');
            $this->redirect($volver);
        }

        $errores = [];
        $tmp = $this->validarImagen('captura', 'archivo de la captura', $errores, true);
        if ($errores) {
            $this->flash('error', sprintf('POS-%06d', $id) . ': ' . implode(' ', $errores));
            $this->redirect($volver);
        }

        try {
            $cloud = new CloudinaryUploader();
            $img   = $cloud->subirImagenPrivada($tmp, 'seguimiento_pospago');
        } catch (RuntimeException $e) {
            $this->flash('error', 'No se pudo subir la captura: ' . $e->getMessage());
            $this->redirect($volver);
        }

        if (!$this->solicitudModel->guardarSeguimiento($id, $img, (int) $_SESSION['usuario_id'])) {
            $cloud->eliminar($img['public_id']);
            $this->flash('error', 'No se pudo guardar la captura de ' . sprintf('POS-%06d', $id) . '. Intenta de nuevo.');
            $this->redirect($volver);
        }

        $this->flash('ok', 'Evidencia de seguimiento de ' . sprintf('POS-%06d', $id) . ' guardada correctamente.');
        $this->redirect($volver);
    }

    // GET pospago/evidenciaSeguimiento/{id}: imagen privada (staff o el vendedor dueño)
    public function evidenciaSeguimiento($id = 0)
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'VENDEDOR', 'ENCARGADO']);

        $s = $this->solicitudModel->getById((int) $id);
        $permitido = $s && ($_SESSION['rol'] !== 'VENDEDOR' || (int) $s['asesor_id'] === (int) $_SESSION['usuario_id']);
        if (!$permitido || empty($s['seguimiento_public_id'])) {
            http_response_code(404);
            exit('Sin evidencia');
        }
        $this->entregarImagen($s['seguimiento_public_id'], $s['seguimiento_version'], $s['seguimiento_formato']);
    }

    // =========================================================
    // CAPTURA: listado
    // =========================================================
    public function solicitudes()
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'ENCARGADO']);

        $filtros = [
            'buscar' => trim($_GET['buscar'] ?? ''),
            'estado' => $_GET['estado'] ?? '',
        ];
        $lista = $this->paginar($filtros);

        $this->view('pospago/solicitudes', [
            'vistaActual' => 'pospago-solicitudes',
            'solicitudes' => $lista['filas'],
            'filtros'     => $filtros,
            'pagina'      => $lista['pagina'],
            'paginas'     => $lista['paginas'],
            'total'       => $lista['total'],
        ]);
    }

    // =========================================================
    // Detalle (Captura/Admin: editable; Vendedor dueño: solo lectura + comprobante)
    // =========================================================
    public function detalle($id = 0)
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'VENDEDOR', 'ENCARGADO']);
        $id = (int) $id;
        // ENCARGADO_01 (llega desde Movistar): solo lectura.
        // Los demás ENCARGADO gestionan el trámite igual que CAPTURA (formularios de edición).
        $esEncargadoUno = $_SESSION['rol'] === 'ENCARGADO'
            && strcasecmp((string) ($_SESSION['correo'] ?? ''), 'ENCARGADO_01') === 0;
        $soloLectura = $esEncargadoUno;
        $esCaptura = in_array($_SESSION['rol'], ['ADMIN', 'CAPTURA'], true)
            || ($_SESSION['rol'] === 'ENCARGADO' && !$esEncargadoUno);

        $s = $this->solicitudPermitida($id);

        $errores = [];
        $exito   = null;
        $form    = null;   // valores reenviados si hubo error

        if ($esCaptura && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $accion = $_POST['accion'] ?? '';
            $r = $this->procesarOperativo($s, $accion);
            if ($r['ok']) {
                $this->flash('ok', $r['mensaje']);
                $this->redirect('pospago/detalle/' . $id);
            }
            $errores = $r['errores'];
            $form    = $_POST;
        }

        // Vendedor dueño: corrige los datos de una solicitud rechazada por "datos personales erróneos"
        if (!$esCaptura && !$soloLectura && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'corregir') {
            $r = $this->procesarCorreccion($s);
            if ($r['ok']) {
                $this->flash('ok', $r['mensaje']);
                $this->redirect('pospago/misSolicitudes&estado=REVISION');
            }
            $errores = $r['errores'];
            $form    = $_POST;
        }

        $flash = $this->tomarFlash();
        if ($flash) {
            if ($flash['tipo'] === 'ok') {
                $exito = $flash['msg'];
            } else {
                $errores[] = $flash['msg'];
            }
        }

        $this->view('pospago/detalle', [
            'vistaActual' => $esEncargadoUno ? 'pospago-movistar' : (($esCaptura || $soloLectura) ? 'pospago-solicitudes' : 'pospago-mis'),
            's'           => $s,
            'esCaptura'   => $esCaptura,
            'soloLectura' => $soloLectura,
            'esEncargadoUno' => $esEncargadoUno,
            'errores'     => $errores,
            'exito'       => $exito,
            'form'        => $form,
        ]);
    }

    // GET pospago/ine/{id}/{frente|reverso}: el servidor descarga la imagen privada
    public function ine($id = 0, $lado = 'frente')
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'ENCARGADO']);

        $s = $this->solicitudModel->getById((int) $id);
        if (!$s || !in_array($lado, ['frente', 'reverso'], true)) {
            http_response_code(404);
            exit('No encontrado');
        }
        $this->entregarImagen(
            $s['ine_' . $lado . '_public_id'],
            $s['ine_' . $lado . '_version'],
            $s['ine_' . $lado . '_formato']
        );
    }

    // GET pospago/comprobante/{id}: comprobante de pago (Captura/Admin o el vendedor dueño)
    public function comprobante($id = 0)
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'VENDEDOR', 'ENCARGADO']);

        $s = $this->solicitudModel->getById((int) $id);
        $permitido = $s && ($_SESSION['rol'] !== 'VENDEDOR' || (int) $s['asesor_id'] === (int) $_SESSION['usuario_id']);
        if (!$permitido || empty($s['comprobante_public_id'])) {
            http_response_code(404);
            exit('Sin comprobante');
        }
        $this->entregarImagen($s['comprobante_public_id'], $s['comprobante_version'], $s['comprobante_formato']);
    }

    // =========================================================
    // CAPTURA: carga de Excel de Movistar
    // =========================================================
    public function movistar()
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'ENCARGADO']);

        // Entre los ENCARGADO, solo el usuario ENCARGADO_01 entra aquí, y solo consulta las
        // PENDIENTES: no ve gestionadas ni puede cargar archivos
        $soloPendientes = ($_SESSION['rol'] ?? '') === 'ENCARGADO';
        if ($soloPendientes) {
            $this->exigirEncargadoUno();
        }
        if ($soloPendientes && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->redirect('pospago/movistar');
        }

        $tab = $_GET['tab'] ?? 'pendientes';
        if (!in_array($tab, ['pendientes', 'gestionadas', 'cargar'], true) || $soloPendientes) {
            $tab = 'pendientes';
        }
        // Subir / confirmar un archivo siempre se muestra en la pestaña "Cargar archivo"
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tab = 'cargar';
        }

        $data = [
            'vistaActual' => 'pospago-movistar',
            'errores'     => [],
            'exito'       => null,
            'preview'     => null,
            'tab'         => $tab,
            'soloPendientes' => $soloPendientes,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $accion = $_POST['accion'] ?? '';

            if ($accion === 'previsualizar') {
                $r = $this->previsualizarMovistar();
                if ($r['error']) {
                    $data['errores'][] = $r['error'];
                } else {
                    $data['preview'] = $r['preview'];
                }
            } elseif ($accion === 'confirmar') {
                $r = $this->confirmarMovistar();
                if ($r['error']) {
                    $data['errores'][] = $r['error'];
                } else {
                    $data['exito'] = $r['mensaje'];
                }
            }
        }

        // Contadores de las pestañas y tabla de la pestaña activa
        $data['contPendientes']  = $this->movistarModel->contar('pendientes');
        $data['contGestionadas'] = $this->movistarModel->contar('gestionadas');
        $data['buscar'] = trim($_GET['buscar'] ?? '');
        if ($tab !== 'cargar') {
            $porPag  = 15;
            $total   = $this->movistarModel->contar($tab, $data['buscar']);
            $paginas = max(1, (int) ceil($total / $porPag));
            $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);
            $data['filas']   = $this->movistarModel->getLista($tab, $data['buscar'], $porPag, ($pagina - 1) * $porPag);
            $data['total']   = $total;
            $data['pagina']  = $pagina;
            $data['paginas'] = $paginas;
        }

        $this->view('pospago/carga_movistar', $data);
    }

    // =========================================================
    // VENDEDOR: sus trámites exitosos
    //   Exitoso = Realizada + SNS MOVISTAR + llamada ACTIVA CONTESTO / ACTIVA NO CONTESTO
    // =========================================================
    public function misExitosos()
    {
        $this->requireRole(['VENDEDOR']);

        $desde  = $this->fechaFiltro($_GET['desde'] ?? '');
        $hasta  = $this->fechaFiltro($_GET['hasta'] ?? '');
        $buscar = trim($_GET['buscar'] ?? '');
        $asesor = (int) $_SESSION['usuario_id'];

        $porPag  = 15;
        $total   = $this->solicitudModel->contarExitosas($asesor, $desde, $hasta, $buscar);
        $paginas = max(1, (int) ceil($total / $porPag));
        $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        $this->view('pospago/mis_exitosos', [
            'vistaActual' => 'pospago-exitosos',
            'filas'       => $this->solicitudModel->getExitosas($asesor, $desde, $hasta, $buscar, $porPag, ($pagina - 1) * $porPag),
            'filtros'     => ['desde' => $desde, 'hasta' => $hasta, 'buscar' => $buscar],
            'total'       => $total,
            'pagina'      => $pagina,
            'paginas'     => $paginas,
        ]);
    }

    /** Devuelve Y-m-d válida o ''. */
    private function fechaFiltro($v)
    {
        $v = trim((string) $v);
        return ($v !== '' && $this->fechaValida($v)) ? $v : '';
    }

    // =========================================================
    // Internos
    // =========================================================

    /** Listado paginado reutilizable. */
    private function paginar(array &$filtros)
    {
        if (!in_array($filtros['estado'] ?? '', ['REVISION', 'REALIZADA', 'RECHAZADA'], true)) {
            $filtros['estado'] = '';
        }
        $porPag  = 10;
        $total   = $this->solicitudModel->contar($filtros);
        $paginas = max(1, (int) ceil($total / $porPag));
        $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        return [
            'filas'   => $this->solicitudModel->getLista($filtros, $porPag, ($pagina - 1) * $porPag),
            'total'   => $total,
            'pagina'  => $pagina,
            'paginas' => $paginas,
        ];
    }

    /** Devuelve la solicitud si el usuario puede verla; si no, redirige. */
    // Entre los ENCARGADO, solo el correo ENCARGADO_01 consulta Movistar/SNS y el detalle de trámites
    private function exigirEncargadoUno()
    {
        if (strcasecmp((string) ($_SESSION['correo'] ?? ''), 'ENCARGADO_01') !== 0) {
            $this->redirect('dashboard/index');
        }
    }

    private function solicitudPermitida($id)
    {
        $s = $this->solicitudModel->getById((int) $id);
        $rol = $_SESSION['rol'];
        $propia = $s && (int) $s['asesor_id'] === (int) $_SESSION['usuario_id'];

        if (!$s || ($rol === 'VENDEDOR' && !$propia)) {
            $this->redirect($rol === 'VENDEDOR' ? 'pospago/misSolicitudes' : (($rol === 'ENCARGADO' && strcasecmp((string) ($_SESSION['correo'] ?? ''), 'ENCARGADO_01') === 0) ? 'pospago/movistar' : 'pospago/solicitudes'));
        }
        return $s;
    }

    private function flash($tipo, $msg)
    {
        $_SESSION['pospago_flash'] = ['tipo' => $tipo, 'msg' => $msg];
    }

    private function tomarFlash()
    {
        $f = $_SESSION['pospago_flash'] ?? null;
        unset($_SESSION['pospago_flash']);
        return $f;
    }

    private function entregarImagen($publicId, $version, $formato)
    {
        try {
            $cloud = new CloudinaryUploader();
            $img = $cloud->descargar($cloud->urlFirmada($publicId, $version, $formato));
        } catch (RuntimeException $e) {
            http_response_code(502);
            exit('No se pudo cargar la imagen.');
        }
        header('Content-Type: ' . ($img['tipo'] ?: 'image/jpeg'));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        echo $img['cuerpo'];
        exit;
    }

    /** Valida una imagen subida; devuelve la ruta temporal o null (y agrega el error). */
    private function validarImagen($campo, $etiqueta, array &$errores, $permitirWebp = false)
    {
        $f = $_FILES[$campo] ?? null;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
            $errores[] = "Adjunta el $etiqueta.";
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $errores[] = "No se pudo recibir el $etiqueta.";
            return null;
        }
        if ($f['size'] > 5 * 1024 * 1024) {
            $errores[] = "El $etiqueta pesa más de 5 MB.";
            return null;
        }
        $permitidos = [IMAGETYPE_JPEG, IMAGETYPE_PNG];
        if ($permitirWebp && defined('IMAGETYPE_WEBP')) {
            $permitidos[] = IMAGETYPE_WEBP;
        }
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !in_array($info[2], $permitidos, true)) {
            $errores[] = "El $etiqueta debe ser una imagen " . ($permitirWebp ? 'JPG, PNG o WEBP.' : 'JPG o PNG.');
            return null;
        }
        return $f['tmp_name'];
    }

    /** Fecha de nacimiento: formato AAAA-MM-DD real, entre 1900 y hoy. */
    private function fechaNacimientoValida($v)
    {
        $d = DateTime::createFromFormat('Y-m-d', (string) $v);
        return $d && $d->format('Y-m-d') === $v && $v >= '1900-01-01' && $v <= date('Y-m-d');
    }

    // ---------------------------------------------------------
    // Alta de solicitud (validaciones del lado servidor)
    // ---------------------------------------------------------
    private function procesarGuardado()
    {
        $p = $_POST;
        $e = [];
        $t = function ($k) use ($p) {
            return mb_strtoupper(trim((string) ($p[$k] ?? '')), 'UTF-8');   // todo en MAYÚSCULAS
        };
        $soloDig = function ($v) {
            return preg_replace('/\D/', '', (string) $v);
        };

        // ----- Datos personales -----
        $nombre = $t('nombre_completo');
        if (mb_strlen($nombre) < 5) $e[] = 'Escribe el nombre completo del cliente.';

        $estadoNac = $t('estado_nacimiento');
        if ($estadoNac === '') $e[] = 'Indica el estado de nacimiento.';

        $fechaNac = trim((string) ($p['fecha_nacimiento'] ?? ''));
        if (!$this->fechaNacimientoValida($fechaNac)) $e[] = 'Indica una fecha de nacimiento válida.';

        $curp = strtoupper($t('curp'));
        if (strlen($curp) !== 18) {
            $e[] = 'La CURP debe tener exactamente 18 caracteres.';
        } elseif (!preg_match('/^[A-Z]{4}\d{6}[HM][A-Z]{2}[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/', $curp)) {
            $e[] = 'La CURP no tiene un formato válido.';
        } elseif ($dup = $this->solicitudModel->curpExiste($curp)) {
            $e[] = 'Esta CURP ya está registrada en otra solicitud; no se puede duplicar.';
        }

        $correo = strtolower(trim((string) ($p['correo'] ?? '')));   // el correo queda en minúsculas
        if (!preg_match('/^[a-z0-9._%+\-]+@gmail\.com$/', $correo)) {
            $e[] = 'El correo debe ser una cuenta de Gmail (@gmail.com).';
        }

        $tel = $soloDig($t('telefono_contacto'));
        if (strlen($tel) !== 10) $e[] = 'El número de contacto debe tener 10 dígitos.';

        // ----- Asesor: el vendedor logueado; solo ADMIN puede elegir -----
        $asesorId = ($_SESSION['rol'] === 'VENDEDOR')
            ? (int) $_SESSION['usuario_id']
            : (int) ($p['asesor_id'] ?? 0);
        $asesor = $this->solicitudModel->getVendedorPorId($asesorId);
        if (!$asesor) $e[] = 'Selecciona el asesor (usuario con rol vendedor).';

        // ----- Domicilio INE -----
        $ineCp  = $soloDig($t('ine_cp'));
        $ineOcr = $soloDig($t('ine_ocr'));
        if ($t('ine_calle') === '')     $e[] = 'Escribe la calle del domicilio de la INE.';
        if ($t('ine_numero') === '' && $t('ine_mz') === '' && $t('ine_lt') === '') {
            $e[] = 'Escribe el número, o la manzana (MZ) y el lote (LT), del domicilio de la INE.';
        }
        if ($t('ine_municipio') === '') $e[] = 'Escribe el municipio del domicilio de la INE.';
        if ($t('ine_estado') === '')    $e[] = 'Escribe el estado del domicilio de la INE.';
        if (strlen($ineCp) !== 5)       $e[] = 'El CP del domicilio de la INE debe tener 5 dígitos.';
        if (!preg_match('/^\d{12,13}$/', $ineOcr)) $e[] = 'El OCR de la INE debe tener 12 o 13 dígitos.';

        // ----- Compañía del trámite: MOVISTAR o BAIT -----
        $compania = $t('compania_original');
        if (!in_array($compania, ['MOVISTAR', 'BAIT'], true)) {
            $e[] = 'Selecciona la compañía del trámite (Movistar o BAIT).';
            $compania = '';
        }
        $esBait = $compania === 'BAIT';

        // ----- Modalidad de SIM -----
        $tipoSim = $t('tipo_sim');
        $modelo  = null;
        $iccEntrega = null;
        $imei = null;
        $numAsignadoBait = null;
        $ent = ['calle' => null, 'numero' => null, 'mz' => null, 'lt' => null,
                'colonia' => null, 'municipio' => null, 'estado' => null, 'cp' => null,
                'calle1' => null, 'calle2' => null, 'referencias' => null];

        if ($esBait) {
            // BAIT: IMEI del equipo y SIM eSIM (ICC + número asignado) o entrega inmediata (ICC de 20)
            $imei = $soloDig($t('imei'));
            if (!preg_match('/^\d{13,17}$/', $imei)) $e[] = 'El IMEI del equipo debe tener de 13 a 17 dígitos.';

            if ($tipoSim === 'ESIM') {
                $iccEntrega = preg_replace('/\s+/', '', $t('icc_esim'));
                if (!preg_match('/^[0-9A-Z]{18,22}$/', $iccEntrega)) {
                    $e[] = 'Captura el ICC de la eSIM (18 a 22 caracteres, letras y números).';
                } elseif ($this->solicitudModel->iccExiste($iccEntrega)) {
                    $e[] = 'Ese ICC ya está asignado a otra solicitud.';
                }
                $numAsignadoBait = $soloDig($t('numero_asignado'));
                if (strlen($numAsignadoBait) !== 10) $e[] = 'El número asignado de la eSIM debe tener 10 dígitos.';
            } elseif ($tipoSim === 'ENTREGA_INMEDIATA') {
                $iccEntrega = preg_replace('/\s+/', '', $t('icc'));
                if (!preg_match('/^[0-9A-Z]{20}$/', $iccEntrega)) {
                    $e[] = 'El ICC de la entrega inmediata debe tener exactamente 20 caracteres (letras y números).';
                } elseif ($this->solicitudModel->iccExiste($iccEntrega)) {
                    $e[] = 'Ese ICC ya está asignado a otra solicitud.';
                }
            } else {
                $e[] = 'Selecciona el tipo de SIM (eSIM o entrega inmediata).';
            }
        } elseif ($tipoSim === 'ESIM') {
            $modelo = $t('modelo_equipo');
            if ($modelo === '') $e[] = 'Indica el modelo del equipo para la eSIM.';
        } elseif ($tipoSim === 'FISICA') {
            $entCp = $soloDig($t('entrega_cp'));
            foreach (['calle' => 'la calle', 'colonia' => 'la colonia',
                      'municipio' => 'el municipio', 'estado' => 'el estado'] as $k => $et) {
                if ($t('entrega_' . $k) === '') $e[] = "Escribe $et de la dirección de entrega.";
            }
            if ($t('entrega_numero') === '' && $t('entrega_mz') === '' && $t('entrega_lt') === '') {
                $e[] = 'En la entrega escribe el número, o la manzana (MZ) y el lote (LT).';
            }
            if (strlen($entCp) !== 5) $e[] = 'El CP de entrega debe tener 5 dígitos.';
            $ent = [
                'calle' => $t('entrega_calle'), 'numero' => $t('entrega_numero'),
                'mz' => $t('entrega_mz'), 'lt' => $t('entrega_lt'),
                'colonia' => $t('entrega_colonia'), 'municipio' => $t('entrega_municipio'),
                'estado' => $t('entrega_estado'), 'cp' => $entCp,
                'calle1' => $t('entrega_entre_calle1'), 'calle2' => $t('entrega_entre_calle2'),
                'referencias' => $t('entrega_referencias'),
            ];
        } elseif ($tipoSim === 'ENTREGA_INMEDIATA') {
            // Solo se pide el ICC con el que queda el trámite
            $iccEntrega = preg_replace('/\s+/', '', $t('icc'));
            if (!preg_match('/^[0-9A-Z]{18,22}$/', $iccEntrega)) {
                $e[] = 'Captura el ICC de la entrega inmediata (18 a 22 caracteres, letras y números).';
            } elseif ($this->solicitudModel->iccExiste($iccEntrega)) {
                $e[] = 'Ese ICC ya está asignado a otra solicitud.';
            }
        } else {
            $e[] = 'Selecciona el tipo de SIM (eSIM, física o entrega inmediata).';
        }

        // ----- Trámite y plan -----
        $tramite = $t('tipo_tramite');
        if (!in_array($tramite, ['PORTABILIDAD', 'PREPAGO'], true)) {
            $e[] = 'Selecciona el tipo de trámite: portabilidad o prepago.';
            $tramite = '';
        }

        $plan = $this->planModel->getById((int) ($p['plan_id'] ?? 0));
        if (!$plan || ($tramite !== '' && $plan['tipo_tramite'] !== $tramite)
            || ($compania !== '' && $plan['compania'] !== $compania)) {
            $e[] = 'Selecciona un plan válido para el trámite elegido.';
        }

        $portar = null;
        $nip    = null;
        if ($tramite === 'PORTABILIDAD') {
            $portar = $soloDig($t('numero_a_portar'));
            $nip    = $soloDig($t('nip'));
            if (strlen($portar) !== 10) $e[] = 'El número a portar debe tener 10 dígitos.';
            if ($portar !== '' && $portar === $tel) {
                $e[] = 'El número de contacto no puede ser el mismo que el número a portar.';
            }
            if (strlen($nip) !== 4) $e[] = 'El NIP de portabilidad debe tener 4 dígitos.';
        }

        // ----- Archivos: INE obligatoria; comprobante opcional -----
        $frente  = $this->validarImagen('ine_frente', 'frente de la INE', $e);
        $reverso = $this->validarImagen('ine_reverso', 'reverso de la INE', $e);

        $opcionComp = ($p['comprobante_opcion'] ?? 'PENDIENTE') === 'SUBIR' ? 'SUBIR' : 'PENDIENTE';
        $comp = null;
        if ($opcionComp === 'SUBIR') {
            $comp = $this->validarImagen('comprobante', 'comprobante de pago', $e, true);
        }

        if ($e) {
            return ['ok' => false, 'errores' => $e];
        }

        // ----- Subida a Cloudinary (privada) -----
        $subidos = [];
        $cloud = null;
        try {
            $cloud = new CloudinaryUploader();
            $subidos['frente']  = $cloud->subirImagenPrivada($frente);
            $subidos['reverso'] = $cloud->subirImagenPrivada($reverso);
            if ($comp) {
                $subidos['comp'] = $cloud->subirImagenPrivada($comp, 'comprobantes_pospago');
            }
        } catch (RuntimeException $ex) {
            if ($cloud) {
                foreach ($subidos as $s) {
                    $cloud->eliminar($s['public_id']);
                }
            }
            return ['ok' => false, 'errores' => ['No se pudieron guardar los archivos: ' . $ex->getMessage()]];
        }

        $nombreAsesor = trim($asesor['nombre'] . ' ' . $asesor['apellido']);
        $c = $subidos['comp'] ?? null;

        $id = false;
        $errorCreate = '';
        try {
        $id = $this->solicitudModel->create([
            'fecha_creacion' => date('Y-m-d'),
            'asesor_id' => $asesor['usuario_id'], 'asesor_nombre' => $nombreAsesor,
            'nombre_completo' => $nombre, 'estado_nacimiento' => $estadoNac, 'fecha_nacimiento' => $fechaNac,
            'curp' => $curp, 'correo' => $correo, 'telefono_contacto' => $tel,
            'ine_calle' => $t('ine_calle'), 'ine_numero' => $t('ine_numero'),
            'ine_mz' => $t('ine_mz'), 'ine_lt' => $t('ine_lt'),
            'ine_colonia' => $t('ine_colonia'), 'ine_municipio' => $t('ine_municipio'),
            'ine_estado' => $t('ine_estado'), 'ine_cp' => $ineCp, 'ine_ocr' => $ineOcr,
            'compania_original' => $compania,
            'tipo_sim' => $tipoSim, 'modelo_equipo' => $modelo, 'imei' => $imei, 'icc' => $iccEntrega,
            'entrega_calle' => $ent['calle'], 'entrega_numero' => $ent['numero'],
            'entrega_mz' => $ent['mz'], 'entrega_lt' => $ent['lt'],
            'entrega_colonia' => $ent['colonia'], 'entrega_municipio' => $ent['municipio'],
            'entrega_estado' => $ent['estado'], 'entrega_cp' => $ent['cp'],
            'entrega_entre_calle1' => $ent['calle1'], 'entrega_entre_calle2' => $ent['calle2'],
            'entrega_referencias' => $ent['referencias'],
            'tipo_tramite' => $tramite, 'plan_id' => $plan['plan_id'],
            'plan_nombre' => $plan['nombre'], 'plan_precio' => $plan['precio_mensual'],
            'plan_comision' => $plan['comision'],
            'numero_a_portar' => $portar, 'nip' => $nip,
            // BAIT eSIM: el número asignado lo captura el vendedor.
            // Si no, en portabilidad numero_asignado conserva el número a portar.
            'numero_asignado' => $numAsignadoBait ?: (($tramite === 'PORTABILIDAD') ? $portar : null),
            'ine_frente_public_id' => $subidos['frente']['public_id'],
            'ine_frente_version' => $subidos['frente']['version'],
            'ine_frente_formato' => $subidos['frente']['formato'],
            'ine_reverso_public_id' => $subidos['reverso']['public_id'],
            'ine_reverso_version' => $subidos['reverso']['version'],
            'ine_reverso_formato' => $subidos['reverso']['formato'],
            'comprobante_estado' => $c ? 'RECIBIDO' : 'PENDIENTE',
            'comprobante_public_id' => $c ? $c['public_id'] : null,
            'comprobante_version' => $c ? $c['version'] : null,
            'comprobante_formato' => $c ? $c['formato'] : null,
        ]);
        } catch (Throwable $ex) {
            // Índice único de CURP (carrera entre dos altas simultáneas)
            $errorCreate = (stripos($ex->getMessage(), 'uq_curp') !== false || stripos($ex->getMessage(), 'Duplicate') !== false)
                ? 'Esta CURP ya está registrada; no se puede duplicar.'
                : 'No se pudo guardar la solicitud. Intenta de nuevo.';
            error_log('Pospago create: ' . $ex->getMessage());
        }

        if (!$id) {
            foreach ($subidos as $s) {
                $cloud->eliminar($s['public_id']);
            }
            return ['ok' => false, 'errores' => [$errorCreate !== '' ? $errorCreate : 'No se pudo guardar la solicitud. Intenta de nuevo.']];
        }

        return [
            'ok' => true,
            'resumen' => [
                'id'           => $id,
                'id_solicitud' => sprintf('POS-%06d', $id),
                'cliente'      => $nombre,
                'fecha'        => date('d/m/Y'),   // solo fecha
                'estado'       => 'Revisión',
                'comprobante'  => $c ? 'Recibido' : 'Pendiente',
            ],
        ];
    }

    // ---------------------------------------------------------
    // Captura: información operativa
    //   accion = guardar | realizar
    // ---------------------------------------------------------
    private function procesarOperativo(array $s, $accion)
    {
        if (!in_array($accion, ['guardar', 'realizar', 'rechazar'], true)) {
            return ['ok' => false, 'errores' => ['Acción no válida.']];
        }
        if ($s['estado'] === 'RECHAZADA') {
            return ['ok' => false, 'errores' => ['La solicitud está Rechazada; ya no se puede gestionar desde aquí.']];
        }
        if ($accion === 'rechazar') {
            return $this->procesarRechazo($s);
        }
        $e = [];
        $p = $_POST;
        $up = function ($k) use ($p) {
            return mb_strtoupper(trim((string) ($p[$k] ?? '')), 'UTF-8');
        };

        // ICC (opcional)
        $icc = preg_replace('/\s+/', '', $up('icc'));
        if ($icc !== '' && !preg_match('/^[0-9A-Z]{18,22}$/', $icc)) {
            $e[] = 'El ICC debe tener entre 18 y 22 caracteres (solo letras y números), o dejarse vacío.';
        } elseif ($icc !== '' && $this->solicitudModel->iccExiste($icc, $s['id'])) {
            $e[] = 'Ese ICC ya está asignado a otra solicitud.';
        }

        // Número de orden
        $orden = $up('numero_orden');
        if ($orden !== '' && !preg_match('/^[A-Z0-9\-_\/]{1,40}$/', $orden)) {
            $e[] = 'El número de orden solo admite letras, números y guiones (máx. 40).';
        }

        // numero_asignado: portabilidad = el número capturado por el vendedor (no se edita)
        if ($s['tipo_tramite'] === 'PORTABILIDAD') {
            $asignado = $s['numero_asignado'] !== null && $s['numero_asignado'] !== ''
                ? $s['numero_asignado'] : $s['numero_a_portar'];
        } else {
            $asignado = preg_replace('/\D/', '', (string) ($p['numero_asignado'] ?? ''));
            if ($asignado !== '' && strlen($asignado) !== 10) {
                $e[] = 'El número prepago asignado debe tener 10 dígitos.';
            }
        }

        // Gestión de estatus (siempre opcional): estatus actual y estatus pago.
        // BAIT solo maneja estatus actual: su estatus pago se conserva como esté.
        $eActual = $this->normalizarEstatusMovistar($p['estatus_actual'] ?? '');
        $ePago   = (($s['compania_original'] ?? 'MOVISTAR') === 'BAIT')
            ? (string) ($s['estatus_pago'] ?? '')
            : $this->normalizarEstatusMovistar($p['estatus_pago'] ?? '');

        // Solo se captura cuando la solicitud ya está Realizada; antes se conserva lo guardado.
        if ($s['estado'] !== 'REALIZADA') {
            $eActual = (string) ($s['estatus_actual'] ?? '');
            $ePago   = (string) ($s['estatus_pago'] ?? '');
        }

        // Para marcar como realizada se exige lo operativo (el ICC sigue siendo opcional)
        if ($accion === 'realizar') {
            if ($s['estado'] !== 'REVISION') {
                $e[] = 'Esta solicitud ya está marcada como Realizada.';
            }
            if ($orden === '') {
                $e[] = 'Captura el número de orden antes de marcarla como Realizada.';
            }
            if ($s['tipo_tramite'] === 'PREPAGO' && strlen((string) $asignado) !== 10) {
                $e[] = 'Captura el número prepago asignado (10 dígitos) antes de marcarla como Realizada.';
            }
        }

        if ($e) {
            return ['ok' => false, 'errores' => $e];
        }

        $this->solicitudModel->guardarOperativo($s['id'], [
            'icc' => $icc, 'numero_orden' => $orden, 'numero_asignado' => $asignado,
            'estatus_actual' => $eActual,
            'estatus_pago' => $ePago,
        ]);

        if ($accion === 'realizar') {
            $usuario = trim((string) ($_SESSION['nombre'] ?? ''));
            if (!$this->solicitudModel->marcarRealizada($s['id'], $usuario)) {
                return ['ok' => false, 'errores' => ['No se pudo marcar como Realizada. Es posible que ya lo estuviera.']];
            }
            return ['ok' => true, 'mensaje' => 'Solicitud marcada como Realizada.' . $this->enviarControlSim($s['id'])];
        }
        // Si ya estaba Realizada y se completó el ICC / línea, se envía lo que estaba pendiente
        $extra = '';
        if ($s['estado'] === 'REALIZADA') {
            $extra = ((string) $s['icc'] !== (string) $icc)
                ? $this->actualizarIccControlSim($s['id'], $s['icc'], $icc)
                : $this->enviarControlSim($s['id'], true);
            // Registra en control_sim (usuario_captura) quién dio Guardar
            require_once __DIR__ . '/../Core/ControlSimExporter.php';
            (new ControlSimExporter($this->solicitudModel))->registrarUsuarioCaptura($s['id'], $this->nombreUsuarioCaptura());
        }
        return ['ok' => true, 'mensaje' => 'Cambios guardados.' . $extra];
    }

    // ---------------------------------------------------------
    // Rechazo (Captura/Admin)
    //   DATOS_PERSONALES_ERRONEOS -> el asesor corrige y reprocesa
    //   LISTA_NEGRA               -> definitivo (nunca se envía a control_sim / chip_propuesta)
    // ---------------------------------------------------------
    private function procesarRechazo(array $s)
    {
        $motivo = (string) ($_POST['motivo_rechazo'] ?? '');
        $coment = null;   // el motivo es suficiente; no se pide comentario
        $e = [];
        if (!in_array($motivo, ['DATOS_PERSONALES_ERRONEOS', 'LISTA_NEGRA'], true)) {
            $e[] = 'Selecciona el motivo del rechazo.';
        }
        if ($s['estado'] !== 'REVISION') {
            $e[] = 'Solo se pueden rechazar solicitudes en Revisión.';
        }
        if ($e) {
            return ['ok' => false, 'errores' => $e];
        }
        $usuario = trim((string) ($_SESSION['nombre'] ?? ''));
        try {
            $ok = $this->solicitudModel->rechazar($s['id'], $motivo, $coment, $usuario);
        } catch (Throwable $ex) {
            error_log('Pospago rechazar: ' . $ex->getMessage());
            return ['ok' => false, 'errores' => ['No se pudo rechazar: falta ejecutar el SQL migracion_rechazos_pospago.sql en la base de datos. (' . $ex->getMessage() . ')']];
        }
        if (!$ok) {
            return ['ok' => false, 'errores' => ['No se pudo rechazar la solicitud. Es posible que ya cambiara de estado.']];
        }
        return ['ok' => true, 'mensaje' => 'Solicitud rechazada ('
            . ($motivo === 'LISTA_NEGRA' ? 'lista negra' : 'datos personales erróneos; el asesor podrá corregirla') . ').'];
    }

    // ---------------------------------------------------------
    // Asesor: corrige datos del cliente y reprocesa la solicitud
    // ---------------------------------------------------------
    private function procesarCorreccion(array $s)
    {
        if ($s['estado'] !== 'RECHAZADA' || $s['motivo_rechazo'] !== 'DATOS_PERSONALES_ERRONEOS') {
            return ['ok' => false, 'errores' => ['Esta solicitud no se puede corregir.']];
        }
        $p = $_POST;
        $e = [];
        $t = function ($k) use ($p) {
            return mb_strtoupper(trim((string) ($p[$k] ?? '')), 'UTF-8');
        };
        $soloDig = function ($v) {
            return preg_replace('/\D/', '', (string) $v);
        };

        $nombre = $t('nombre_completo');
        if (mb_strlen($nombre) < 5) $e[] = 'Escribe el nombre completo del cliente.';
        $estadoNac = $t('estado_nacimiento');
        if ($estadoNac === '') $e[] = 'Indica el estado de nacimiento.';

        $fechaNac = trim((string) ($p['fecha_nacimiento'] ?? ''));
        if (!$this->fechaNacimientoValida($fechaNac)) $e[] = 'Indica una fecha de nacimiento válida.';

        $curp = strtoupper($t('curp'));
        if (strlen($curp) !== 18) {
            $e[] = 'La CURP debe tener exactamente 18 caracteres.';
        } elseif (!preg_match('/^[A-Z]{4}\d{6}[HM][A-Z]{2}[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/', $curp)) {
            $e[] = 'La CURP no tiene un formato válido.';
        } elseif ($this->solicitudModel->curpExiste($curp, $s['id'])) {
            $e[] = 'Esta CURP ya está registrada en otra solicitud; no se puede duplicar.';
        }

        $correo = strtolower(trim((string) ($p['correo'] ?? '')));
        if (!preg_match('/^[a-z0-9._%+\-]+@gmail\.com$/', $correo)) {
            $e[] = 'El correo debe ser una cuenta de Gmail (@gmail.com).';
        }
        $tel = $soloDig($t('telefono_contacto'));
        if (strlen($tel) !== 10) {
            $e[] = 'El número de contacto debe tener 10 dígitos.';
        } elseif ($s['tipo_tramite'] === 'PORTABILIDAD' && $tel === (string) $s['numero_a_portar']) {
            $e[] = 'El número de contacto no puede ser el mismo que el número a portar.';
        }

        $ineCp  = $soloDig($t('ine_cp'));
        $ineOcr = $soloDig($t('ine_ocr'));
        if ($t('ine_calle') === '')     $e[] = 'Escribe la calle del domicilio de la INE.';
        if ($t('ine_numero') === '' && $t('ine_mz') === '' && $t('ine_lt') === '') {
            $e[] = 'Escribe el número, o la manzana (MZ) y el lote (LT), del domicilio de la INE.';
        }
        if ($t('ine_colonia') === '')   $e[] = 'Escribe la colonia del domicilio de la INE.';
        if ($t('ine_municipio') === '') $e[] = 'Escribe el municipio del domicilio de la INE.';
        if ($t('ine_estado') === '')    $e[] = 'Escribe el estado del domicilio de la INE.';
        if (strlen($ineCp) !== 5)       $e[] = 'El CP del domicilio de la INE debe tener 5 dígitos.';
        if (!preg_match('/^\d{12,13}$/', $ineOcr)) $e[] = 'El OCR de la INE debe tener 12 o 13 dígitos.';

        if ($e) {
            return ['ok' => false, 'errores' => $e];
        }

        try {
            $ok = $this->solicitudModel->corregirYReprocesar($s['id'], $_SESSION['usuario_id'], [
                'nombre_completo' => $nombre, 'estado_nacimiento' => $estadoNac, 'fecha_nacimiento' => $fechaNac, 'curp' => $curp,
                'correo' => $correo, 'telefono_contacto' => $tel,
                'ine_calle' => $t('ine_calle'), 'ine_numero' => $t('ine_numero'),
                'ine_mz' => $t('ine_mz'), 'ine_lt' => $t('ine_lt'),
                'ine_colonia' => $t('ine_colonia'), 'ine_municipio' => $t('ine_municipio'),
                'ine_estado' => $t('ine_estado'), 'ine_cp' => $ineCp, 'ine_ocr' => $ineOcr,
            ]);
        } catch (Throwable $ex) {
            error_log('Pospago corregir: ' . $ex->getMessage());
            $dup = stripos($ex->getMessage(), 'Duplicate') !== false;
            return ['ok' => false, 'errores' => [$dup ? 'Esta CURP ya está registrada; no se puede duplicar.' : 'No se pudo guardar la corrección. Intenta de nuevo.']];
        }
        if (!$ok) {
            return ['ok' => false, 'errores' => ['No se pudo reprocesar la solicitud. Es posible que ya cambiara de estado.']];
        }
        return ['ok' => true, 'mensaje' => 'Datos corregidos. La solicitud volvió a Revisión para su seguimiento.'];
    }

    /** Solo el nombre (sin apellido) del usuario logueado, para usuario_captura en control_sim. */
    private function nombreUsuarioCaptura()
    {
        try {
            $db = new Database();
            $db->query('SELECT nombre FROM usuarios WHERE usuario_id = :id');
            $db->bind(':id', (int) ($_SESSION['usuario_id'] ?? 0));
            $u = $db->single();
            if ($u && trim((string) $u['nombre']) !== '') {
                return trim((string) $u['nombre']);
            }
        } catch (Throwable $e) {
            error_log('nombreUsuarioCaptura: ' . $e->getMessage());
        }
        // Respaldo: primera palabra del nombre completo de la sesión
        $partes = preg_split('/\s+/', trim((string) ($_SESSION['nombre'] ?? '')));
        return (string) ($partes[0] ?? '');
    }

    /** Envía el trámite a control_sim y devuelve un texto corto para el mensaje. */
    private function enviarControlSim($id, $silencioso = false)
    {
        require_once __DIR__ . '/../Core/ControlSimExporter.php';
        // Quien da Guardar / Realizada queda como usuario_captura en control_sim
        $r = (new ControlSimExporter($this->solicitudModel))->enviar((int) $id, $this->nombreUsuarioCaptura());
        switch ($r['estado']) {
            case ControlSimExporter::ENVIADO:
                return ' Enviada a control_sim.';
            case ControlSimExporter::PENDIENTE:
                return $silencioso ? '' : ' No se envió a control_sim (' . $r['detalle'] . ' Se enviará al completarlo).';
            case ControlSimExporter::ERROR:
                return ' ATENCIÓN: no se pudo enviar a control_sim (' . $r['detalle'] . ') — quedó pendiente de reenviar.';
            default:
                return '';
        }
    }

    /** El ICC cambió en un trámite ya Realizado: se refleja también en control_sim. */
    private function actualizarIccControlSim($id, $anterior, $nuevo)
    {
        require_once __DIR__ . '/../Core/ControlSimExporter.php';
        $r = (new ControlSimExporter($this->solicitudModel))->alCambiarIcc((int) $id, $anterior, $nuevo);
        switch ($r['estado']) {
            case ControlSimExporter::ACTUALIZADO:
            case ControlSimExporter::ENVIADO:
                return ' ICC actualizado también en control_sim.';
            case ControlSimExporter::SIN_FILA:
            case ControlSimExporter::ERROR:
                return ' ATENCIÓN: ' . $r['detalle'];
            default:
                return '';
        }
    }

    private function fechaValida($ymd)
    {
        $d = DateTime::createFromFormat('Y-m-d', $ymd);
        return $d && $d->format('Y-m-d') === $ymd;
    }

    // ---------------------------------------------------------
    // Carga de Excel de Movistar
    // ---------------------------------------------------------
    private function previsualizarMovistar()
    {
        $f = $_FILES['archivo'] ?? null;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
            return ['error' => 'Selecciona el archivo de Excel.', 'preview' => null];
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'No se pudo recibir el archivo.', 'preview' => null];
        }
        if ($f['size'] > 5 * 1024 * 1024) {
            return ['error' => 'El archivo pesa más de 5 MB.', 'preview' => null];
        }
        // Compañía del archivo: MOVISTAR se relaciona por DN (numero_asignado); BAIT por ICC (y solo trae estatus actual)
        $compania = strtoupper(trim((string) ($_POST['compania'] ?? '')));
        if (!in_array($compania, ['MOVISTAR', 'BAIT'], true)) {
            return ['error' => 'Elige de qué compañía es el archivo (Movistar o BAIT).', 'preview' => null];
        }
        $esBait = $compania === 'BAIT';

        try {
            $filas = SimpleSpreadsheetReader::leer($f['tmp_name'], $f['name']);
        } catch (RuntimeException $ex) {
            return ['error' => $ex->getMessage(), 'preview' => null];
        }
        if (!$filas) {
            return ['error' => 'El archivo no tiene datos.', 'preview' => null];
        }

        // ----- Detectar encabezados -----
        $norm = function ($v) {
            $v = mb_strtolower(trim((string) $v), 'UTF-8');
            return strtr($v, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        };
        // $cLinea = columna de la llave: la línea (MOVISTAR) o el ICC (BAIT)
        $cLinea = $cActual = $cPago = null;
        $reLlave = $esBait ? '/(icc|iccid|sim)/' : '/(linea|numero|telefono|celular|msisdn|^dn$)/';
        $inicio = 0;
        foreach ($filas[0] as $i => $v) {
            $n = $norm($v);
            // Primero los estatus (su encabezado puede incluir "línea")
            if ($cPago === null && strpos($n, 'pago') !== false && preg_match('/(estatus|status|estado)/', $n)) $cPago = $i;
            elseif ($cActual === null && preg_match('/(estatus|status|estado)/', $n)) $cActual = $i;
            elseif ($cLinea === null && preg_match($reLlave, $n)) $cLinea = $i;
        }
        if ($cLinea !== null || $cActual !== null || $cPago !== null) {
            $inicio = 1;
            if ($esBait && ($cLinea === null || $cActual === null)) {
                return ['error' => 'No encontré las columnas "ICC" y "Estatus actual" en el encabezado del archivo de BAIT.', 'preview' => null];
            }
            if (!$esBait && ($cLinea === null || $cActual === null || $cPago === null)) {
                return ['error' => 'No encontré las columnas "DN", "Estatus actual" y "Estatus pago" en el encabezado.', 'preview' => null];
            }
        } else {
            // Sin encabezado. MOVISTAR: A = DN, B = estatus actual, C = estatus pago. BAIT: A = ICC, B = estatus actual.
            $cLinea = 0; $cActual = 1; $cPago = $esBait ? null : 2;
        }
        if ($esBait) {
            $cPago = null;   // BAIT no usa estatus pago aunque el archivo lo traiga
        }

        // ----- Analizar cada fila -----
        $analisis = [];
        $vistas   = [];   // linea => índice de la primera aparición
        for ($i = $inicio; $i < count($filas); $i++) {
            $fila = $filas[$i];
            $numFila = $i + 1;
            $crudo  = trim((string) ($fila[$cLinea] ?? ''));
            $linea  = $esBait ? $this->normalizarIcc($crudo) : $this->normalizarLinea($crudo);
            $actual = $this->normalizarEstatusMovistar($fila[$cActual] ?? '');
            $pago   = $esBait ? '' : $this->normalizarEstatusMovistar($fila[$cPago] ?? '');
            $pasa   = FiltroEstatus::pasa($compania, $actual, $pago);
            $regla  = FiltroEstatus::regla($compania);

            $r = [
                'fila' => $numFila, 'linea' => $linea !== null ? $linea : $crudo,
                'estatus_actual' => $actual, 'estatus_pago' => $pago, 'pasa' => $pasa,
                'estado' => 'OK', 'mensaje' => '', 'solicitud_id' => null, 'cliente' => '', 'importar' => false,
            ];

            if ($linea === null) {
                $r['estado'] = 'ERROR';
                $r['mensaje'] = $esBait ? 'ICC inválido (18 a 22 caracteres, letras y números).' : 'DN inválido (deben ser 10 dígitos).';
            } elseif ($actual === '' && $pago === '') {
                $r['estado'] = 'AVISO';
                $r['mensaje'] = ($esBait ? 'Sin estatus actual' : 'Sin estatus actual ni estatus pago') . '; se ignora (sigue pendiente).';
            } else {
                $coinc = $esBait ? $this->movistarModel->porIcc($linea) : $this->movistarModel->porLinea($linea);
                if (count($coinc) === 0) {
                    $r['estado'] = 'ERROR'; $r['mensaje'] = 'No coincide con ninguna solicitud.';
                } elseif (count($coinc) > 1) {
                    $ids = array_map(function ($c) { return sprintf('POS-%06d', $c['id']); }, $coinc);
                    $r['estado'] = 'ERROR';
                    $r['mensaje'] = ($esBait ? 'El ICC' : 'El DN') . ' está en varias solicitudes (' . implode(', ', $ids) . '); corrígelo manualmente.';
                } else {
                    $sol = $coinc[0];
                    $r['solicitud_id'] = (int) $sol['id'];
                    $r['cliente'] = $sol['nombre_completo'];
                    $r['importar'] = true;
                    $compSol = $sol['compania_original'] ?? 'MOVISTAR';
                    $antes = FiltroEstatus::pasa($compSol, $sol['estatus_actual'] ?? '', $sol['estatus_pago'] ?? '');
                    $sinCambio = (string) $sol['estatus_actual'] === $actual && ($esBait || (string) $sol['estatus_pago'] === $pago);
                    if ($compSol !== $compania) {
                        $r['estado'] = 'ERROR'; $r['importar'] = false;
                        $r['mensaje'] = 'El trámite es de ' . $compSol . '; súbelo en un archivo de ' . $compSol . '.';
                    } elseif ($sol['estado'] !== 'REALIZADA') {
                        $r['estado'] = 'ERROR'; $r['importar'] = false;
                        $r['mensaje'] = 'La solicitud aún no está Realizada; solo se gestiona lo Realizado.';
                    } elseif ($sinCambio) {
                        $r['estado'] = 'AVISO'; $r['importar'] = false;
                        $r['mensaje'] = 'Ya tenía estos estatus; sin cambios.';
                    } elseif ($antes && !$pasa) {
                        $r['estado'] = 'AVISO';
                        $r['mensaje'] = 'Ya pasaba el filtro; con este cambio regresa a pendientes de la Gestión de estatus y sale de las siguientes gestiones.';
                    } elseif (!$pasa) {
                        $r['mensaje'] = 'No pasa a vinculación (se requiere ' . $regla . ').';
                    } else {
                        $r['mensaje'] = 'Pasa a Gestión de vinculación.';
                    }
                }

                // Duplicados dentro del archivo
                if (isset($vistas[$linea])) {
                    $primeraR = &$analisis[$vistas[$linea]];
                    if ($primeraR['estatus_actual'] === $actual && $primeraR['estatus_pago'] === $pago) {
                        $r['estado'] = 'AVISO'; $r['importar'] = false;
                        $r['mensaje'] = 'Duplicada en el archivo (idéntica a la fila ' . $primeraR['fila'] . '); se ignora.';
                    } else {
                        $r['estado'] = 'ERROR'; $r['importar'] = false;
                        $r['mensaje'] = 'Duplicada con datos distintos a la fila ' . $primeraR['fila'] . '.';
                        if ($primeraR['importar']) {
                            $primeraR['estado'] = 'ERROR'; $primeraR['importar'] = false;
                            $primeraR['mensaje'] = 'Duplicada con datos distintos (fila ' . $numFila . ').';
                        }
                    }
                    unset($primeraR);
                } else {
                    $vistas[$linea] = count($analisis);
                }
            }
            $analisis[] = $r;
        }

        if (!$analisis) {
            return ['error' => 'El archivo no tiene filas de datos debajo del encabezado.', 'preview' => null];
        }

        // Guardamos en sesión solo lo que se va a aplicar
        $aplicar = [];
        $cuenta = ['total' => count($analisis), 'importar' => 0, 'pasan' => 0, 'avisos' => 0, 'errores' => 0];
        foreach ($analisis as $r) {
            if ($r['estado'] === 'ERROR') $cuenta['errores']++;
            if ($r['estado'] === 'AVISO') $cuenta['avisos']++;
            if ($r['importar']) {
                $cuenta['importar']++;
                if ($r['pasa']) $cuenta['pasan']++;
                // BAIT: pago = null para no tocar estatus_pago
                $aplicar[] = ['id' => $r['solicitud_id'], 'actual' => $r['estatus_actual'], 'pago' => $esBait ? null : $r['estatus_pago']];
            }
        }
        $token = bin2hex(random_bytes(16));
        $_SESSION['pospago_movistar'] = ['token' => $token, 'filas' => $aplicar, 'archivo' => $f['name'], 'compania' => $compania];

        return ['error' => null, 'preview' => [
            'filas' => $analisis, 'cuenta' => $cuenta, 'token' => $token, 'archivo' => $f['name'], 'compania' => $compania,
        ]];
    }

    private function confirmarMovistar()
    {
        $carga = $_SESSION['pospago_movistar'] ?? null;
        $token = (string) ($_POST['token'] ?? '');
        if (!$carga || !hash_equals($carga['token'], $token)) {
            return ['error' => 'La carga expiró o ya fue aplicada. Sube el archivo de nuevo.', 'mensaje' => null];
        }
        unset($_SESSION['pospago_movistar']);   // evita aplicarla dos veces

        $compania = $carga['compania'] ?? 'MOVISTAR';
        $ok = 0;
        $pasan = 0;
        foreach ($carga['filas'] as $f) {
            if ($this->solicitudModel->actualizarMovistar($f['id'], $f['actual'], $f['pago'])) {
                $ok++;
                if (FiltroEstatus::pasa($compania, $f['actual'], $f['pago'])) $pasan++;
            }
        }
        return ['error' => null, 'mensaje' => "Carga de $compania aplicada: $ok solicitud(es) actualizada(s); $pasan con "
            . FiltroEstatus::regla($compania) . ' pasaron a Gestión de vinculación.'];
    }

    /** ICC en mayúsculas, sin espacios; null si no tiene 18 a 22 letras / números. */
    private function normalizarIcc($v)
    {
        $v = strtoupper(preg_replace('/\s+/', '', (string) $v));
        return preg_match('/^[0-9A-Z]{18,22}$/', $v) ? $v : null;
    }

    /** Estatus de Movistar en mayúsculas, sin acentos ni espacios dobles ('' si viene vacío). */
    private function normalizarEstatusMovistar($v)
    {
        $v = mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $v)), 'UTF-8');
        $v = strtr($v, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U']);
        return mb_substr($v, 0, 30, 'UTF-8');
    }

    /** Devuelve 10 dígitos o null. Acepta +52 / 52 al inicio. */
    private function normalizarLinea($v)
    {
        $d = preg_replace('/\D/', '', (string) $v);
        if (strlen($d) === 12 && substr($d, 0, 2) === '52') {
            $d = substr($d, 2);
        }
        return strlen($d) === 10 ? $d : null;
    }
}
