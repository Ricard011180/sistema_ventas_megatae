<?php
/**
 * VentaController
 * Panel "Ventas" -> submenú "eSIM".
 *
 * - Pestañas "Pendientes" / "Exitosos" / "Rechazados": solo lo que este
 *   vendedor ya sacó como venta (chip_esim.asesor = nombre completo del
 *   usuario en sesión).
 * - Ya NO existe la pestaña "Disponibles". El vendedor saca ventas con el
 *   botón "Sacar venta" (modal con buscador de ICC), que internamente
 *   consulta los chips asignados a él + la BOLSA GENERAL (chips sin asesor).
 *   Los chips asignados a otro vendedor NO aparecen ni se pueden tomar.
 *
 * Al "sacar" una venta, el chip se ASIGNA al vendedor que la registra
 * (ver ChipEsim::registrarVenta) y se captura el tipo_venta
 * (PUBLICIDAD u ORGANICO). producto/precio/recarga/comisión ya vienen
 * fijados desde la carga de stock.
 *
 * Accesible para ADMIN y VENDEDOR.
 */
require_once __DIR__ . '/../Core/CloudinaryUploader.php';

class VentaController extends Controller
{
    private $chipEsimModel;
    private $cuentaPagoModel;

    const TIPOS_VENTA_VALIDOS = ['PUBLICIDAD', 'ORGANICO', 'EVENTO'];
    const POR_PAGINA = 10;

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'VENDEDOR']);
        $this->chipEsimModel = $this->model('ChipEsim');
        $this->cuentaPagoModel = $this->model('CuentaPago');
    }

    // GET /venta/esim?tab=pendiente|exitoso|rechazado&pagina=N
    // POST /venta/esim  -> registra la venta
    public function esim()
    {
        $tabsValidas = [
            'pendiente'  => 'PENDIENTE',
            'exitoso'    => 'EXITOSO',
            'rechazado'  => 'RECHAZADO',
        ];

        $tab = $_GET['tab'] ?? 'pendiente';
        if (!array_key_exists($tab, $tabsValidas)) {
            $tab = 'pendiente';
        }

        $nombreVendedor = $_SESSION['nombre'];

        $data = [
            'vistaActual' => 'venta-esim',
            'tab'         => $tab,
            'error'       => '',
            'exito'       => '',
            'abrirModal'  => false,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $resultado = $this->procesarVenta($nombreVendedor);
            $data['error'] = $resultado['error'];
            $data['exito'] = $resultado['exito'];
            $data['abrirModal'] = $resultado['abrirModal'];
        }

        // ---- Paginación (10 en 10) ----
        $total = $this->chipEsimModel->countByAsesorYEstatus($nombreVendedor, $tabsValidas[$tab]);

        $totalPaginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = (int) ($_GET['pagina'] ?? 1);
        if ($pagina < 1) {
            $pagina = 1;
        } elseif ($pagina > $totalPaginas) {
            $pagina = $totalPaginas;
        }
        $offset = ($pagina - 1) * self::POR_PAGINA;

        $data['chips'] = $this->chipEsimModel->getByAsesorYEstatus($nombreVendedor, $tabsValidas[$tab], self::POR_PAGINA, $offset);

        $data['pagina'] = $pagina;
        $data['totalPaginas'] = $totalPaginas;
        $data['totalRegistros'] = $total;
        $data['porPagina'] = self::POR_PAGINA;

        // Lo que este vendedor puede tomar (asignados a él + bolsa general),
        // SIN paginar, para el buscador de ICC del modal.
        $data['disponibles'] = $this->chipEsimModel->getDisponiblesParaAsesor($nombreVendedor);

        // Cuentas a las que se pudo enviar el pago (paso 2 del formulario)
        $data['cuentas'] = $this->cuentaPagoModel->getActivas();

        $this->view('venta/esim', $data);
    }

    // GET /venta/buscarVentas&q=...  -> JSON: sus ventas (con estatus), si el ICC está disponible en stock,
    // si ya lo registró otro asesor; sin resultados = no existe en la base de datos.
    // Lo usa el buscador de Ventas · SIM y del panel del vendedor.
    public function buscarVentas()
    {
        $q = preg_replace('/\s+/', '', trim((string) ($_GET['q'] ?? '')));
        $filas = [];
        if (mb_strlen($q) >= 3) {
            $yo = (string) $_SESSION['nombre'];
            foreach ($this->chipEsimModel->buscarEnBase($yo, $q) as $c) {
                $dueno = trim((string) ($c['asesor'] ?? ''));
                $esMia = ($dueno !== '' && $dueno === $yo);
                $est   = $c['estatus'] === 'POR_VALIDAR' ? 'PENDIENTE' : $c['estatus'];

                if ($c['estatus'] === 'DISPONIBLE') {
                    // En stock: disponible para mí (bolsa general o asignado a mí) o asignado a otro asesor
                    $est = ($dueno === '' || $esMia) ? 'DISPONIBLE' : 'OTRO_ASESOR';
                } elseif (!$esMia) {
                    // Ya vendido por otro asesor: solo se avisa, sin datos de la venta
                    $filas[] = ['icc' => $c['icc'], 'dn' => null, 'compania' => null, 'tipo' => null,
                                'producto' => null, 'venta' => null, 'fecha' => null,
                                'estatus' => 'YA_REGISTRADO', 'motivo' => null];
                    continue;
                }

                $filas[] = [
                    'icc'     => $c['icc'],
                    'dn'      => $c['dn'],
                    'compania'=> $c['compania'],
                    'tipo'    => ($c['tipo_sim'] ?? 'ESIM') === 'FISICA' ? 'Física' : 'eSIM',
                    'producto'=> $c['producto'],
                    'venta'   => $est === 'DISPONIBLE' || $est === 'OTRO_ASESOR' ? null : $c['tipo_venta'],
                    'fecha'   => $est === 'DISPONIBLE' || $est === 'OTRO_ASESOR' ? null : $c['fecha_registro_venta'],
                    'estatus' => $est,
                    'motivo'  => $est === 'RECHAZADO' ? $c['comentario_rechazo'] : null,
                ];
            }
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['q' => $q, 'resultados' => $filas], JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function procesarVenta($nombreVendedor)
    {
        $chipId = $_POST['chip_id'] ?? '';
        $dnPost = trim($_POST['dn'] ?? '');
        $tipoVenta = strtoupper(trim($_POST['tipo_venta'] ?? ''));

        $resultado = ['error' => '', 'exito' => '', 'abrirModal' => false];

        if ($chipId === '' || $tipoVenta === '') {
            $resultado['error'] = 'Busca y selecciona el ICC y elige el tipo de venta.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        if (!in_array($tipoVenta, self::TIPOS_VENTA_VALIDOS, true)) {
            $resultado['error'] = 'El tipo de venta debe ser "Con publicidad" u "Orgánico".';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        // El DN se decide en el servidor: si el chip ya trae DN se respeta
        // (no se pide ni se puede cambiar); si es NULL/vacío, es obligatorio.
        $chip = $this->chipEsimModel->getById($chipId);
        if (!$chip) {
            $resultado['error'] = 'El ICC seleccionado no existe.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        $dnChip = trim($chip['dn'] ?? '');
        if ($dnChip !== '') {
            $dn = $dnChip;
        } else {
            if ($dnPost === '') {
                $resultado['error'] = 'Este ICC no tiene número asignado: captura el DN.';
                $resultado['abrirModal'] = true;
                return $resultado;
            }
            $dn = $dnPost;
        }

        // El UPDATE solo afecta chips DISPONIBLES sin asesor o asignados a
        // este mismo vendedor (ver ChipEsim::registrarVenta).
        // ----- Paso 2: datos del pago -----
        $metodo = strtoupper(trim($_POST['pago_metodo'] ?? ''));
        $cuentaId = (int) ($_POST['pago_cuenta_id'] ?? 0);
        $referencia = strtoupper(trim($_POST['pago_referencia'] ?? ''));

        if (!in_array($metodo, ['TRANSFERENCIA', 'DEPOSITO', 'EFECTIVO'], true)) {
            $resultado['error'] = 'Selecciona el método de pago: transferencia, depósito o efectivo.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        $cuenta = null;
        if ($metodo !== 'EFECTIVO') {
            $cuenta = $this->cuentaPagoModel->getById($cuentaId);
            if (!$cuenta || $cuenta['metodo'] !== $metodo) {
                $resultado['error'] = 'Selecciona la cuenta a la que se envió el pago.';
                $resultado['abrirModal'] = true;
                return $resultado;
            }
        }

        // Efectivo: la referencia es opcional; en los demás métodos es obligatoria
        if (($metodo !== 'EFECTIVO' || $referencia !== '') && !preg_match('/^[A-Z0-9\-]{4,40}$/', $referencia)) {
            $resultado['error'] = 'El número de referencia debe tener de 4 a 40 caracteres (letras, números o guion).';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        // Efectivo: no lleva comprobante (si llegara un archivo, se ignora).
        // Transferencia / depósito: comprobante obligatorio, PRIVADO en Cloudinary.
        $cloud = null;
        $img = ['public_id' => null, 'version' => null, 'formato' => null];
        if ($metodo !== 'EFECTIVO') {
            $errorImagen = '';
            $tmp = $this->validarComprobante($errorImagen);
            if ($tmp === null) {
                $resultado['error'] = $errorImagen;
                $resultado['abrirModal'] = true;
                return $resultado;
            }
            try {
                $cloud = new CloudinaryUploader();
                $img = $cloud->subirImagenPrivada($tmp, 'comprobantes_pago');
            } catch (RuntimeException $e) {
                $resultado['error'] = 'No se pudo guardar el comprobante: ' . $e->getMessage();
                $resultado['abrirModal'] = true;
                return $resultado;
            }
        }

        $pago = [
            'metodo'                => $metodo,
            'cuenta_id'             => $cuenta ? $cuenta['cuenta_id'] : null,
            'cuenta_texto'          => $cuenta ? CuentaPago::etiqueta($cuenta) : 'EFECTIVO',
            'referencia'            => $referencia !== '' ? $referencia : null,
            'comprobante_public_id' => $img['public_id'],
            'comprobante_version'   => $img['version'],
            'comprobante_formato'   => $img['formato'],
        ];

        $ok = $this->chipEsimModel->registrarVenta($chipId, $nombreVendedor, $dn, $tipoVenta, $pago);

        if (!$ok) {
            // No dejamos un comprobante huérfano en Cloudinary
            if ($cloud && $img['public_id']) {
                $cloud->eliminar($img['public_id']);
            }
            $resultado['error'] = 'Ese ICC ya no está disponible para ti (otro vendedor lo tomó o está asignado a otro asesor). Elige otro.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        $resultado['exito'] = 'Venta registrada correctamente. El chip quedó asignado a ti y está POR VALIDAR: revisarán tu comprobante de pago.';
        return $resultado;
    }

    // Valida el archivo del comprobante. Devuelve la ruta temporal o null
    // (dejando el motivo en $error).
    private function validarComprobante(&$error)
    {
        $f = $_FILES['comprobante'] ?? null;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
            $error = 'Sube la imagen del comprobante de pago.';
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $error = 'No se pudo recibir la imagen del comprobante.';
            return null;
        }
        if ($f['size'] > 5 * 1024 * 1024) {
            $error = 'La imagen del comprobante pesa más de 5 MB.';
            return null;
        }
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $error = 'El comprobante debe ser una imagen JPG, PNG o WEBP.';
            return null;
        }
        return $f['tmp_name'];
    }
}