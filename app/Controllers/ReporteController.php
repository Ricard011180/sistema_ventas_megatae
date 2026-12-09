<?php
/**
 * ReporteController
 * Panel "Reportes" (eSIM y Pospago): total de ventas y utilidad (comisión) por vendedor,
 * y el detalle de cada ICC vendido, ambos en la misma página (sin
 * pestañas en el sistema).
 *
 * Filtros disponibles: fecha_desde, fecha_hasta, estatus, producto,
 * compania, tipo_venta (PUBLICIDAD/ORGANICO).
 *
 * El botón "Descargar Excel" genera UN SOLO archivo .xlsx REAL (formato
 * OOXML nativo, no un truco HTML) con DOS HOJAS de verdad: "Resumen por
 * vendedor" y "Detalle de ventas". Se construye con SimpleXlsxWriter
 * (app/Core/SimpleXlsxWriter.php), sin ninguna librería externa.
 *
 * Accesible para ADMIN y ENCARGADO.
 */
class ReporteController extends Controller
{
    private $chipEsimModel;

    const TIPOS_VENTA_VALIDOS = ['PUBLICIDAD', 'ORGANICO','EVENTO'];

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'ENCARGADO']);
        $this->chipEsimModel = $this->model('ChipEsim');
        require_once __DIR__ . '/../Core/SimpleXlsxWriter.php';
    }

    // GET /reporte/ventas?buscar=1&estatus=&fecha_desde=&fecha_hasta=&producto=&compania=&tipo_venta=
    // No consulta nada hasta que el usuario mande el formulario de filtros
    // (detectado por el campo oculto "buscar"): así la página entra vacía,
    // sin cargar todo el histórico de ventas de una vez.
    public function ventas()
    {
        $filtros = $this->leerFiltros();
        $haBuscado = isset($_GET['buscar']);

        $porVendedor = [];
        $detalle = [];
        $totales = $this->calcularTotales([]);

        if ($haBuscado) {
            $porVendedor = $this->chipEsimModel->getReporteVentasPorVendedor($filtros);
            $detalle = $this->chipEsimModel->getDetalleVentas($filtros);
            $totales = $this->calcularTotales($porVendedor);
        }

        $data = [
            'vistaActual' => 'reporte-ventas',
            'filtros'     => $filtros,
            'haBuscado'   => $haBuscado,
            'companias'   => $this->chipEsimModel->getCompaniasDistintas(),
            'porVendedor' => $porVendedor,
            'detalle'     => $detalle,
            'totales'     => $totales,
        ];

        $this->view('reporte/ventas', $data);
    }

    // GET /reporte/exportarVentas?... (mismos filtros)
    // Descarga UN archivo .xlsx REAL con 2 hojas: Resumen por vendedor y Detalle de ventas.
    public function exportarVentas()
    {
        $filtros = $this->leerFiltros();

        $porVendedor = $this->chipEsimModel->getReporteVentasPorVendedor($filtros);
        $detalle = $this->chipEsimModel->getDetalleVentas($filtros);
        $totales = $this->calcularTotales($porVendedor);

        $xlsx = new SimpleXlsxWriter();
        $xlsx->agregarHoja('Resumen por vendedor', $this->filasResumen($porVendedor, $totales));
        $xlsx->agregarHoja('Detalle de ventas', $this->filasDetalle($detalle));

        $nombreArchivo = 'reporte_ventas_' . date('Y-m-d_His') . '.xlsx';
        $xlsx->descargar($nombreArchivo); // manda headers y hace exit()
    }

    // =========================================================
    // Reporte de POSPAGO
    // =========================================================

    // GET /reporte/pospago?buscar=1&fecha_desde=&fecha_hasta=&estado=&tipo_tramite=&asesor_id=
    public function pospago()
    {
        $model = $this->model('ReportePospago');
        $filtros = $this->leerFiltrosPospago();
        $haBuscado = isset($_GET['buscar']);

        $porVendedor = [];
        $detalle = [];
        if ($haBuscado) {
            $porVendedor = $model->porVendedor($filtros);
            $detalle = $model->detalle($filtros);
        }

        $tot = ['total' => 0, 'revision' => 0, 'realizadas' => 0, 'rechazadas' => 0, 'exitosas' => 0, 'comision' => 0];
        foreach ($porVendedor as $f) {
            foreach ($tot as $k => $_) {
                $tot[$k] += (float) $f[$k];
            }
        }

        $this->view('reporte/pospago', [
            'vistaActual' => 'reporte-pospago',
            'filtros'     => $filtros,
            'haBuscado'   => $haBuscado,
            'vendedores'  => $model->vendedores(),
            'porVendedor' => $porVendedor,
            'detalle'     => $detalle,
            'totales'     => $tot,
            'etiquetas'   => $this->etiquetasPospago(),
        ]);
    }

    // GET /reporte/exportarPospago?... (mismos filtros): .xlsx con 2 hojas
    public function exportarPospago()
    {
        $model = $this->model('ReportePospago');
        $filtros = $this->leerFiltrosPospago();
        $porVendedor = $model->porVendedor($filtros);
        $detalle = $model->detalle($filtros);

        $E = SimpleXlsxWriter::ESTILO_ENCABEZADO;
        $T = function ($v, $est = null) {
            return ['valor' => $v, 'tipo' => 'texto', 'estilo' => $est ?? SimpleXlsxWriter::ESTILO_CELDA];
        };
        $N = function ($v, $est = null) {
            return ['valor' => (float) $v, 'tipo' => 'numero', 'estilo' => $est ?? SimpleXlsxWriter::ESTILO_NUMERO];
        };
        $I = function ($v, $est = null) {
            return ['valor' => (int) $v, 'tipo' => 'numero', 'estilo' => $est ?? SimpleXlsxWriter::ESTILO_ENTERO];
        };

        // ---- Hoja 1: resumen por vendedor
        $r = [[$T('Vendedor', $E), $T('Total', $E), $T('En revisión', $E), $T('Realizadas', $E),
               $T('Rechazadas', $E), $T('Exitosas', $E), $T('Comisión (realizadas)', $E)]];
        $tot = ['total' => 0, 'revision' => 0, 'realizadas' => 0, 'rechazadas' => 0, 'exitosas' => 0, 'comision' => 0];
        foreach ($porVendedor as $f) {
            $r[] = [$T($f['asesor_nombre'], SimpleXlsxWriter::ESTILO_AZUL), $I($f['total']), $I($f['revision']),
                    $I($f['realizadas']), $I($f['rechazadas']), $I($f['exitosas']),
                    $N($f['comision'], SimpleXlsxWriter::ESTILO_NUMERO_VERDE)];
            foreach ($tot as $k => $_) {
                $tot[$k] += (float) $f[$k];
            }
        }
        $TE = SimpleXlsxWriter::ESTILO_TOTAL_ENTERO;
        $r[] = [$T('TOTAL', SimpleXlsxWriter::ESTILO_TOTAL), $I($tot['total'], $TE), $I($tot['revision'], $TE),
                $I($tot['realizadas'], $TE), $I($tot['rechazadas'], $TE), $I($tot['exitosas'], $TE),
                $N($tot['comision'], SimpleXlsxWriter::ESTILO_TOTAL_VERDE)];

        // ---- Hoja 2: detalle
        $et = $this->etiquetasPospago();
        $cols = ['ID', 'Fecha', 'Estado', 'Motivo de rechazo', 'Vendedor', 'Cliente', 'CURP', 'Correo', 'Teléfono',
                 'Trámite', 'Tipo de SIM', 'ICC', 'Plan', 'Precio', 'Comisión', 'Número a portar', 'Número asignado',
                 'No. orden', 'Realizada por', 'Fecha realizada', 'Fecha rechazo', 'Estatus actual (Movistar)', 'Estatus pago (Movistar)',
                 'Vinculación', 'Compañía SNS', 'Gestión de llamada', 'Fecha gestión llamada (pago)', 'Exitosa'];
        $d = [array_map(function ($c) use ($T, $E) { return $T($c, $E); }, $cols)];
        foreach ($detalle as $f) {
            $exitosa = $f['estado'] === 'REALIZADA' && $f['compania_telefonica_sns'] === 'MOVISTAR'
                && in_array($f['gestion_llamada'], ['ACTIVA_CONTESTO', 'ACTIVA_NO_CONTESTO'], true);
            $d[] = [
                $T('POS-' . str_pad((string) $f['id'], 6, '0', STR_PAD_LEFT), SimpleXlsxWriter::ESTILO_NEGRITA),
                $T($f['fecha_creacion']),
                $T($et['estado'][$f['estado']] ?? $f['estado']),
                $T($et['motivo'][$f['motivo_rechazo']] ?? ''),
                $T($f['asesor_nombre'], SimpleXlsxWriter::ESTILO_AZUL),
                $T($f['nombre_completo']), $T($f['curp']), $T($f['correo']), $T($f['telefono_contacto']),
                $T($f['tipo_tramite']), $T($f['tipo_sim'] ?? ''), $T($f['icc'] ?? ''),
                $T($f['plan_nombre'], SimpleXlsxWriter::ESTILO_AZUL),
                $N($f['plan_precio']), $N($f['plan_comision'], SimpleXlsxWriter::ESTILO_NUMERO_VERDE),
                $T($f['numero_a_portar'] ?? ''), $T($f['numero_asignado'] ?? ''), $T($f['numero_orden'] ?? ''),
                $T($f['usuario_realizada'] ?? ''), $T($f['fecha_realizada'] ?? ''), $T($f['fecha_rechazo'] ?? ''),
                $T($f['estatus_actual'] ?? ''), $T($f['estatus_pago'] ?? ''), $T($f['gestion_vinculacion'] ?? ''),
                $T($f['compania_telefonica_sns'] ?? ''), $T($et['llamada'][$f['gestion_llamada']] ?? ''),
                $T($f['fecha_gestion_llamada_pago'] ?? ''),
                $T($exitosa ? 'SI' : 'NO'),
            ];
        }

        $xlsx = new SimpleXlsxWriter();
        $xlsx->agregarHoja('Resumen por vendedor', $r);
        $xlsx->agregarHoja('Detalle de pospago', $d);
        $xlsx->descargar('reporte_pospago_' . date('Y-m-d_His') . '.xlsx'); // manda headers y hace exit()
    }

    private function etiquetasPospago()
    {
        return [
            'estado' => ['REVISION' => 'Revisión', 'REALIZADA' => 'Realizada', 'RECHAZADA' => 'Rechazada'],
            'motivo' => ['DATOS_PERSONALES_ERRONEOS' => 'Datos personales erróneos', 'LISTA_NEGRA' => 'Lista negra'],
            'llamada' => ['CONTESTO' => 'Contestó', 'BUZON' => 'Buzón', 'NO_EXISTE' => 'No existe',
                          'ACTIVA_CONTESTO' => 'Activa contestó', 'ACTIVA_NO_CONTESTO' => 'Activa no contestó'],
        ];
    }

    private function leerFiltrosPospago()
    {
        $fecha = function ($v) {
            $v = trim((string) $v);
            $d = DateTime::createFromFormat('Y-m-d', $v);
            return ($d && $d->format('Y-m-d') === $v) ? $v : '';
        };
        $estado = strtoupper(trim($_GET['estado'] ?? ''));
        $tramite = strtoupper(trim($_GET['tipo_tramite'] ?? ''));
        return [
            'fecha_desde'  => $fecha($_GET['fecha_desde'] ?? ''),
            'fecha_hasta'  => $fecha($_GET['fecha_hasta'] ?? ''),
            'estado'       => in_array($estado, ['REVISION', 'REALIZADA', 'RECHAZADA'], true) ? $estado : '',
            'tipo_tramite' => in_array($tramite, ['PORTABILIDAD', 'PREPAGO'], true) ? $tramite : '',
            'asesor_id'    => (int) ($_GET['asesor_id'] ?? 0) ?: '',
        ];
    }

    // Lee y normaliza los filtros comunes a ventas() y exportarVentas()
    private function leerFiltros()
    {
        $tipoVenta = strtoupper(trim($_GET['tipo_venta'] ?? ''));
        if (!in_array($tipoVenta, self::TIPOS_VENTA_VALIDOS, true)) {
            $tipoVenta = '';
        }

        return [
            'estatus'     => $_GET['estatus'] ?? '',
            'fecha_desde' => $_GET['fecha_desde'] ?? '',
            'fecha_hasta' => $_GET['fecha_hasta'] ?? '',
            'producto'    => $_GET['producto'] ?? '',
            'compania'    => $_GET['compania'] ?? '',
            'tipo_venta'  => $tipoVenta,
        ];
    }

    // Suma los totales generales a partir del resultado agrupado por vendedor
    private function calcularTotales($porVendedor)
    {
        $totales = ['total_ventas' => 0, 'suma_precio' => 0, 'suma_recarga' => 0, 'utilidad' => 0];

        foreach ($porVendedor as $fila) {
            $totales['total_ventas'] += (int) $fila['total_ventas'];
            $totales['suma_precio']  += (float) $fila['suma_precio'];
            $totales['suma_recarga'] += (float) $fila['suma_recarga'];
            $totales['utilidad']     += (float) $fila['utilidad'];
        }

        return $totales;
    }

    // Construye las filas (encabezado + datos + total) de la hoja "Resumen por vendedor"
    private function filasResumen($porVendedor, $totales)
    {
        $E = SimpleXlsxWriter::ESTILO_ENCABEZADO;
        $filas = [];

        $filas[] = [
            ['valor' => 'Vendedor', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Total ventas', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Suma precio', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Suma recarga', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Comison', 'tipo' => 'texto', 'estilo' => $E],
        ];

        foreach ($porVendedor as $fila) {
            $filas[] = [
                ['valor' => $fila['asesor'], 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_AZUL],
                ['valor' => (int) $fila['total_ventas'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_ENTERO],
                ['valor' => (float) $fila['suma_precio'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_NUMERO],
                ['valor' => (float) $fila['suma_recarga'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_NUMERO],
                ['valor' => (float) $fila['utilidad'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_NUMERO_VERDE],
            ];
        }

        $filas[] = [
            ['valor' => 'TOTAL', 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_TOTAL],
            ['valor' => $totales['total_ventas'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_TOTAL_ENTERO],
            ['valor' => $totales['suma_precio'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_TOTAL_NUMERO],
            ['valor' => $totales['suma_recarga'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_TOTAL_NUMERO],
            ['valor' => $totales['utilidad'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_TOTAL_VERDE],
        ];

        return $filas;
    }

    // Construye las filas (encabezado + datos) de la hoja "Detalle de ventas"
    private function filasDetalle($detalle)
    {
        $E = SimpleXlsxWriter::ESTILO_ENCABEZADO;
        $etiquetasTipoVenta = ['PUBLICIDAD' => 'PUBLICIDAD', 'ORGANICO' => 'ORGANICO', 'EVENTO' => 'EVENTO'];

        $filas = [];
        $filas[] = [
            ['valor' => 'ICC', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'DN', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Compañía', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Tipo', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Producto', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Precio', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Recarga', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Comisión', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Tipo de venta', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Asesor', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Fecha venta', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Estatus', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Validacion', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Fecha de Validacion', 'tipo' => 'texto', 'estilo' => $E],
            ['valor' => 'Validado Usuario', 'tipo' => 'texto', 'estilo' => $E],


        ];

        foreach ($detalle as $fila) {
            $tipoVenta = $etiquetasTipoVenta[$fila['tipo_venta']] ?? '';

            $filas[] = [
                ['valor' => $fila['icc'], 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_NEGRITA],
                ['valor' => $fila['dn'] ?? '', 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_CELDA],
                ['valor' => $fila['compania'], 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_AZUL],
                ['valor' => $fila['tipo_sim'], 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_AZUL],
                ['valor' => $fila['producto'] ?? '', 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_AZUL],
                ['valor' => (float) $fila['precio'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_NUMERO],
                ['valor' => (float) $fila['recarga'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_NUMERO],
                ['valor' => (float) $fila['comision'], 'tipo' => 'numero', 'estilo' => SimpleXlsxWriter::ESTILO_NUMERO_VERDE],
                ['valor' => $tipoVenta, 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_CELDA],
                ['valor' => $fila['asesor'], 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_CELDA],
                ['valor' => $fila['fecha_registro_venta'] ?? '', 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_CELDA],
                ['valor' => $fila['estatus'], 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_CELDA],
                ['valor' => $fila['validado_pago'], 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_CELDA],
                ['valor' => $fila['fecha_validacion_pago'], 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_CELDA],
                ['valor' => $fila['validado_usuario'], 'tipo' => 'texto', 'estilo' => SimpleXlsxWriter::ESTILO_CELDA],

            ];
        }

        return $filas;
    }
}