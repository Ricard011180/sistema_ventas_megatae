<?php

class StockController extends Controller
{
    private $chipEsimModel;
    private $productoModel;
    private $pospagoModel;

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'ACTIVACION']);
        $this->chipEsimModel = $this->model('ChipEsim');
        $this->productoModel = $this->model('Producto');
        $this->pospagoModel  = $this->model('SolicitudPospago');
    }

    // GET /stock/esim  (tabla)  |  POST /stock/esim  (carga de CSV)
    public function esim()
    {
        $data = [
            'vistaActual' => 'stock-esim',
            'error'       => '',
            'exito'       => '',
        ];

        // Valores del formulario "Agregar SIM" (se conservan si hay error)
        $data['ind'] = ['icc' => '', 'dn' => '', 'compania' => '', 'producto_id' => '', 'asesor' => ''];
        $data['errorInd'] = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (($_POST['accion'] ?? '') === 'individual') {
                $r = $this->procesarIndividual();
                $data['errorInd'] = $r['error'];
                $data['exito']    = $r['exito'];
                $data['ind']      = $r['valores'];
            } else {
                $resultado = $this->procesarCsv($_FILES['csv_file'] ?? null);
                $data['error'] = $resultado['error'];
                $data['exito'] = $resultado['exito'];
            }
        }

        // Catálogo (solo ESIM / FISICA), asesores y compañías para el formulario individual
        $data['catalogo'] = array_values(array_filter(
            $this->productoModel->getAll(),
            function ($p) { return in_array($p['tipo'], ['ESIM', 'FISICA'], true); }
        ));
        $data['vendedores'] = $this->pospagoModel->getVendedores();
        $data['companias']  = $this->chipEsimModel->getCompanias();

        // Paginación de 10 en 10; la búsqueda por ICC/DN se hace en el servidor
        $porPagina = 10;
        $q         = trim($_GET['q'] ?? '');
        $total     = $this->chipEsimModel->contarStock($q);
        $paginas   = max(1, (int) ceil($total / $porPagina));
        $pagina    = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        $data['chips'] = $this->chipEsimModel->paginarStock($porPagina, ($pagina - 1) * $porPagina, $q);
        $data['q']     = $q;
        $data['pg']    = [
            'pagina'  => $pagina,
            'paginas' => $paginas,
            'total'   => $total,
            'por'     => $porPagina,
            'base'    => url('stock/esim') . ($q !== '' ? '&q=' . urlencode($q) : ''),
        ];

        $this->view('stock/esim', $data);
    }

    // POST accion=individual: da de alta UNA SIM con las mismas reglas que el CSV.
    private function procesarIndividual()
    {
        $valores = [
            'icc'         => strtoupper(trim($_POST['icc'] ?? '')),
            'dn'          => trim($_POST['dn'] ?? ''),
            'compania'    => trim($_POST['compania'] ?? ''),
            'producto_id' => (int) ($_POST['producto_id'] ?? 0),
            'asesor'      => trim($_POST['asesor'] ?? ''),
        ];
        $falla = function ($msg) use ($valores) {
            return ['error' => $msg, 'exito' => '', 'valores' => $valores];
        };

        // ICC: exactamente 19 dígitos + "F" mayúscula (20 caracteres)
        if (!preg_match('/^\d{19}F$/', $valores['icc'])) {
            return $falla('El ICC debe tener 19 dígitos y terminar en F mayúscula (20 caracteres).');
        }
        if ($valores['dn'] !== '' && !preg_match('/^\d{7,15}$/', $valores['dn'])) {
            return $falla('El DN solo debe llevar dígitos (de 7 a 15), o déjalo vacío.');
        }
        if ($valores['compania'] === '') {
            return $falla('La compañía es obligatoria.');
        }
        $prod = $valores['producto_id'] > 0 ? $this->productoModel->getById($valores['producto_id']) : null;
        if (!$prod || !in_array($prod['tipo'], ['ESIM', 'FISICA'], true)) {
            return $falla('Selecciona un producto del catálogo.');
        }
        if ($this->chipEsimModel->iccExiste($valores['icc'])) {
            return $falla('El ICC ' . $valores['icc'] . ' ya existe en el stock.');
        }

        // El asesor, si viene, debe ser un VENDEDOR real (vacío = bolsa general)
        $asesor = null;
        if ($valores['asesor'] !== '') {
            foreach ($this->pospagoModel->getVendedores() as $v) {
                if ($v['nombre'] . ' ' . $v['apellido'] === $valores['asesor']) {
                    $asesor = $valores['asesor'];
                    break;
                }
            }
            if ($asesor === null) {
                return $falla('El asesor seleccionado no es válido.');
            }
        }

        $ok = $this->chipEsimModel->create([
            'icc'      => $valores['icc'],
            'dn'       => $valores['dn'] !== '' ? $valores['dn'] : null,
            'compania' => $valores['compania'],
            'tipo_sim' => $prod['tipo'],
            'producto' => $prod['producto'],
            'precio'   => $prod['precio'],
            'recarga'  => $prod['recarga'],
            'comision' => $prod['comision'],
            'asesor'   => $asesor,
        ]);
        if (!$ok) {
            return $falla('No se pudo guardar la SIM.');
        }

        return [
            'error' => '',
            'exito' => 'SIM ' . $valores['icc'] . ' agregada al stock' . ($asesor ? ' (asignada a ' . $asesor . ')' : ' (bolsa general)') . '.',
            'valores' => ['icc' => '', 'dn' => '', 'compania' => $valores['compania'], 'producto_id' => '', 'asesor' => ''],
        ];
    }

    // Procesa el archivo CSV: icc,dn,compania,producto,precio,comision,tipo_sim,asesor
    private function procesarCsv($archivo)
    {
        if (empty($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'Debes seleccionar un archivo CSV válido.', 'exito' => ''];
        }

        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if ($extension !== 'csv') {
            return ['error' => 'El archivo debe tener extensión .csv', 'exito' => ''];
        }

        $handle = fopen($archivo['tmp_name'], 'r');
        if (!$handle) {
            return ['error' => 'No se pudo leer el archivo.', 'exito' => ''];
        }

        $productosValidos = ['PUNTO', 'PREPAGO', 'PORTABILIDAD'];
        $tiposSimValidos  = ['ESIM', 'FISICA'];

        $numFila = 0;
        $insertados = 0;
        $omitidos = [];

        while (($fila = fgetcsv($handle, 0, ',')) !== false) {
            $numFila++;

            // La primera fila es el encabezado
            if ($numFila === 1) {
                continue;
            }

            // Filas totalmente vacías (por ejemplo, líneas en blanco al final)
            if (count($fila) === 1 && trim($fila[0]) === '') {
                continue;
            }

            $icc      = strtoupper(trim($fila[0] ?? ''));
            $dn       = trim($fila[1] ?? '');
            $compania = trim($fila[2] ?? '');
            $producto = strtoupper(trim($fila[3] ?? ''));
            $precio   = trim($fila[4] ?? '');
            $comision = trim($fila[5] ?? '');
            $tipoSim  = strtoupper(trim($fila[6] ?? ''));
            $asesor   = trim($fila[7] ?? '');

            // Aceptar "FÍSICA" / "FISICA" / "eSIM"
            $tipoSim = str_replace(['Í', 'í'], 'I', $tipoSim);

            // ICC: exactamente 19 dígitos + "F" mayúscula (20 caracteres)
            if (!preg_match('/^\d{19}F$/', $icc)) {
                $omitidos[] = "Fila {$numFila}: el ICC \"{$icc}\" debe tener 19 dígitos y terminar en F mayúscula (20 caracteres).";
                continue;
            }

            if ($compania === '' || $producto === '' || $precio === '' || $comision === '' || $tipoSim === '') {
                $omitidos[] = "Fila {$numFila}: faltan datos obligatorios (compañía / producto / precio / comisión / tipo de SIM).";
                continue;
            }

            if (!in_array($tipoSim, $tiposSimValidos, true)) {
                $omitidos[] = "Fila {$numFila}: el tipo de SIM \"{$tipoSim}\" debe ser ESIM o FISICA.";
                continue;
            }

            if (!in_array($producto, $productosValidos, true)) {
                $omitidos[] = "Fila {$numFila}: el producto \"{$producto}\" debe ser PUNTO, PREPAGO o PORTABILIDAD.";
                continue;
            }

            if (!is_numeric($precio) || !is_numeric($comision)) {
                $omitidos[] = "Fila {$numFila}: el precio \"{$precio}\" o la comisión \"{$comision}\" no es un número válido.";
                continue;
            }

            if ($this->chipEsimModel->iccExiste($icc)) {
                $omitidos[] = "Fila {$numFila}: el ICC {$icc} ya existe.";
                continue;
            }

            // La recarga se resuelve desde el catálogo de producto según
            // producto + precio + comisión + tipo (ESIM / FISICA).
            $productoBD = $this->productoModel->buscarPorProductoPrecioComision($producto, $precio, $comision, $tipoSim);
            if (!$productoBD) {
                $omitidos[] = "Fila {$numFila}: no existe un producto {$tipoSim} \"{$producto}\" con precio {$precio} y comisión {$comision} en el catálogo.";
                continue;
            }

            $ok = $this->chipEsimModel->create([
                'icc'      => $icc,
                'dn'       => $dn !== '' ? $dn : null,
                'compania' => $compania,
                'tipo_sim' => $tipoSim,
                'producto' => $productoBD['producto'],
                'precio'   => $productoBD['precio'],
                'recarga'  => $productoBD['recarga'],
                'comision' => $productoBD['comision'],
                'asesor'   => $asesor !== '' ? $asesor : null,
            ]);

            $ok ? $insertados++ : $omitidos[] = "Fila {$numFila}: no se pudo insertar el ICC {$icc}.";
        }

        fclose($handle);

        $exito = "{$insertados} chip(s) cargado(s) correctamente.";
        $error = !empty($omitidos) ? implode(' ', $omitidos) : '';

        return ['error' => $error, 'exito' => $exito];
    }
}