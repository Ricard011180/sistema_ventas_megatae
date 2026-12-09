<?php

require_once __DIR__ . '/../Core/CloudinaryUploader.php';
require_once __DIR__ . '/../Core/VinculacionApi.php';

class RevisionController extends Controller
{
    private $chipEsimModel;
    private $usuarioModel;

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'ENCARGADO']);
        $this->chipEsimModel = $this->model('ChipEsim');
        $this->usuarioModel  = $this->model('Usuario');
    }

    // GET /revision/esim?tab=disponible|pendiente|exitoso|rechazado
    // POST /revision/esim -> accion = aprobar | rechazar | validar_pago
    // (La validación de comprobantes por MEGATAE ya no existe: la venta nace en PENDIENTE
    //  y el comprobante se consulta en la pestaña Pendientes.)
    public function esim()
    {
        // Por si quedó alguna venta de la etapa anterior en POR_VALIDAR: pasa a PENDIENTE
        $this->chipEsimModel->pasarPorValidarAPendiente();

        $tabsValidas = [
            'disponible' => 'DISPONIBLE',
            'pendiente'  => 'PENDIENTE',
            'exitoso'    => 'EXITOSO',
            'rechazado'  => 'RECHAZADO',
        ];
        $tabsVisibles = [
            'disponible' => 'Disponibles',
            'pendiente'  => 'Pendientes',
            'exitoso'    => 'Exitosos',
            'rechazado'  => 'Rechazados',
        ];

        // Valores permitidos para la validación de pago (pestaña Exitosos)
        $opcionesPago = ['VALIDADO', 'RECHAZADO'];

        // Por defecto abrimos en "Pendientes": es lo que se revisa
        $tab = $_GET['tab'] ?? 'pendiente';
        if (!array_key_exists($tab, $tabsValidas)) {
            $tab = 'pendiente';
        }

        $data = [
            'vistaActual'  => 'revision-esim',
            'tab'          => $tab,
            'tabsVisibles' => $tabsVisibles,
            'apiVinculacion' => (new VinculacionApi())->configurada(),
            'error'        => '',
            'exito'        => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $accion = $_POST['accion'] ?? '';
            $chipId = $_POST['chip_id'] ?? '';

            if ($accion === 'aprobar') {
                if ($chipId === '' || !$this->chipEsimModel->marcarExitoso($chipId)) {
                    $data['error'] = 'No se pudo aprobar la venta. Es posible que ya haya sido revisada antes.';
                } else {
                    $data['exito'] = 'Venta marcada como EXITOSO correctamente.';
                }

            } elseif ($accion === 'rechazar') {
                $comentario = trim($_POST['comentario_rechazado'] ?? '');

                if ($chipId === '' || $comentario === '') {
                    $data['error'] = 'Debes indicar el motivo del rechazo.';
                } elseif ($comentario === 'DISPONIBLE') {
                    // Libera la SIM para una nueva venta
                    if (!$this->chipEsimModel->liberarDesdePendiente((int) $chipId, (int) $_SESSION['usuario_id'], $this->nombreUsuarioActual())) {
                        $data['error'] = 'No se pudo liberar la SIM. Es posible que ya haya sido revisada antes.';
                    } else {
                        $data['exito'] = 'La SIM quedó DISPONIBLE para una nueva venta.';
                    }
                } elseif (!$this->chipEsimModel->marcarRechazado($chipId, $comentario)) {
                    $data['error'] = 'No se pudo rechazar la venta. Es posible que ya haya sido revisada antes.';
                } else {
                    $data['exito'] = 'Venta marcada como RECHAZADO correctamente.';
                }

            } elseif ($accion === 'validar_pago') {
                $validado = $_POST['validado_pago'] ?? '';
                $usuario  = $this->nombreUsuarioActual();

                if ($usuario === '') {
                    $data['error'] = 'No se pudo identificar al usuario en sesión.';
                } elseif ($chipId === '' || !in_array($validado, $opcionesPago, true)) {
                    $data['error'] = 'Selecciona una opción válida para la validación de pago.';
                } elseif (!$this->chipEsimModel->marcarValidacionPago($chipId, $validado, $usuario)) {
                    $data['error'] = 'No se pudo guardar la validación de pago. Verifica que la venta esté en EXITOSO y que el valor haya cambiado.';
                } else {
                    $data['exito'] = 'Validación de pago guardada correctamente.';
                }
            }
        }

        // Paginación de 10 en 10 (la búsqueda por ICC/DN se hace en el servidor)
        $porPagina = 10;
        $q         = trim($_GET['q'] ?? '');
        $total     = $this->chipEsimModel->countByEstatus($tabsValidas[$tab], $q);
        $paginas   = max(1, (int) ceil($total / $porPagina));
        $pagina    = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        $data['chips'] = $this->chipEsimModel->getByEstatus($tabsValidas[$tab], $porPagina, ($pagina - 1) * $porPagina, $q);
        $data['q']     = $q;
        $data['pg']    = [
            'pagina'  => $pagina,
            'paginas' => $paginas,
            'total'   => $total,
            'por'     => $porPagina,
            'base'    => url('revision/esim') . '&tab=' . $tab . ($q !== '' ? '&q=' . urlencode($q) : ''),
        ];

        $this->view('revision/esim', $data);
    }

    // =========================================================
    // Consultar vinculación (Pendientes, solo SIM MOVISTAR)
    //   GET  revision/vinculacionPorConsultar -> JSON con los ids a consultar
    //   POST revision/consultarVinculacion    -> consulta una SIM (id) y guarda el resultado
    // El resultado es informativo: la venta se sigue aprobando / rechazando a mano.
    // =========================================================
    public function vinculacionPorConsultar()
    {
        $this->json(function () {
            if (!(new VinculacionApi())->configurada()) {
                return [422, ['ok' => false, 'error' => 'La API de vinculación no está configurada (app/config.php → VINCULACION_API).']];
            }
            return [200, ['ok' => true, 'ids' => $this->chipEsimModel->porConsultarVinculacion()]];
        });
    }

    public function consultarVinculacion()
    {
        $this->json(function () {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                return [405, ['ok' => false, 'error' => 'Método no permitido.']];
            }
            $chip = $this->chipEsimModel->elegibleVinculacion((int) ($_POST['id'] ?? 0));
            if (!$chip) {
                return [404, ['ok' => false, 'error' => 'La SIM no está pendiente, no es de MOVISTAR o no tiene DN.']];
            }
            // DN a 10 dígitos (acepta +52 / 52 al inicio)
            $dn = preg_replace('/\D/', '', (string) $chip['dn']);
            if (strlen($dn) === 12 && substr($dn, 0, 2) === '52') {
                $dn = substr($dn, 2);
            }
            $r = (new VinculacionApi())->consultar($dn);
            $base = ['id' => (int) $chip['id'], 'icc' => $chip['icc'], 'dn' => $chip['dn'], 'detalle' => $r['detalle']];
            if ($r['estado'] === VinculacionApi::ERROR) {
                return [200, $base + ['ok' => false, 'estado' => 'ERROR', 'cambio' => false]];
            }
            $usuario = $this->nombreUsuarioActual();
            if (!$this->chipEsimModel->guardarVinculacion($chip['id'], $r['estado'], $usuario)) {
                return [200, $base + ['ok' => false, 'estado' => 'ERROR', 'cambio' => false, 'detalle' => 'No se pudo guardar el resultado.']];
            }
            return [200, $base + [
                'ok' => true, 'estado' => $r['estado'],
                'cambio' => ($chip['gestion_vinculacion'] ?? null) !== $r['estado'],
                'usuario' => $usuario, 'fecha' => (new DateTime('now', new DateTimeZone('America/Mexico_City')))->format('d/m/Y H:i'),
            ]];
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
            list($codigo, $datos) = $fn();
        } catch (Throwable $e) {
            error_log('RevisionController vinculación: ' . $e->getMessage());
            $codigo = 500;
            $datos = ['ok' => false, 'error' => 'Error del servidor: ' . $e->getMessage()];
        }
        http_response_code($codigo);
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        exit;
    }
    // GET revision/comprobante/{id}: entrega la imagen del comprobante de pago.
    // La imagen es privada en Cloudinary: el servidor la descarga con URL
    // firmada y solo la sirve a los roles de este controlador.
    public function comprobante($id = 0)
    {
        $c = $this->chipEsimModel->getComprobante((int) $id);
        if (!$c) {
            http_response_code(404);
            exit('Sin comprobante');
        }

        try {
            $cloud = new CloudinaryUploader();
            $img = $cloud->descargar(
                $cloud->urlFirmada($c['public_id'], $c['version'], $c['formato'])
            );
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

    /**
     * Devuelve el nombre completo ("nombre apellido") del usuario logueado.
     *
     * 1) Busca el id del usuario en las llaves de sesión más comunes y
     *    consulta la BD con Usuario::findById().
     * 2) Si no encuentra el id, intenta armar el nombre con lo que haya
     *    en la sesión.
     * Devuelve '' si no logra identificarlo.
     */
    private function nombreUsuarioActual()
    {
        $s = $_SESSION ?? [];

        // --- 1) Por id de usuario ---
        $id = $s['usuario_id']
           ?? $s['usuario']['usuario_id']
           ?? $s['user']['usuario_id']
           ?? $s['user_id']
           ?? $s['id']
           ?? $s['usuario']['id']
           ?? $s['user']['id']
           ?? null;

        if ($id !== null && !is_array($id)) {
            $u = $this->usuarioModel->findById($id);
            if ($u) {
                return trim(($u['nombre'] ?? '') . ' ' . ($u['apellido'] ?? ''));
            }
        }

        // --- 2) Por nombre guardado directamente en sesión ---
        foreach ([$s, $s['usuario'] ?? [], $s['user'] ?? []] as $origen) {
            if (!is_array($origen)) {
                continue;
            }
            if (!empty($origen['nombre_completo'])) {
                return trim($origen['nombre_completo']);
            }
            if (!empty($origen['nombre'])) {
                return trim($origen['nombre'] . ' ' . ($origen['apellido'] ?? ''));
            }
        }

        return '';
    }
}