<?php
/**
 * ProductoController
 * Panel "Productos": catálogo usado por Activación (para resolver
 * recarga/comisión al cargar stock) y por Ventas. CRUD completo (alta, edición, borrado)
 * con listado paginado de 10 en 10.
 * Accesible para ADMIN y ENCARGADO.
 */
class ProductoController extends Controller
{
    private $productoModel;

    public function __construct()
    {
        $this->requireRole(['ADMIN', 'ENCARGADO']);
        $this->productoModel = $this->model('Producto');
    }

    const POR_PAGINA = 10;

    // GET /producto/index?q=&pagina=  -> tabla paginada   |   POST -> crea producto
    public function index()
    {
        $q = trim($_GET['q'] ?? '');

        $form = [
            'producto' => '', 'tipo' => '', 'precio' => '', 'recarga' => '', 'comision' => '',
            'error' => '', 'exito' => '', 'abrirModal' => false,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $form = array_merge($form, $this->crear());
        }

        $flash = $_SESSION['producto_flash'] ?? null;
        unset($_SESSION['producto_flash']);
        $errorGeneral = '';
        if ($flash) {
            if ($flash['tipo'] === 'ok') {
                $form['exito'] = $flash['msg'];
            } else {
                $errorGeneral = $flash['msg'];
            }
        }

        $total   = $this->productoModel->contar($q);
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        $this->view('producto/index', array_merge([
            'vistaActual'  => 'productos',
            'productos'    => $this->productoModel->paginar(self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA, $q),
            'q'            => $q,
            'errorGeneral' => $errorGeneral,
            'puedeEditar'  => ($_SESSION['rol'] ?? '') === 'ADMIN',
            'pg'           => [
                'pagina'  => $pagina,
                'paginas' => $paginas,
                'total'   => $total,
                'por'     => self::POR_PAGINA,
                'base'    => url('producto/index') . ($q !== '' ? '&q=' . urlencode($q) : ''),
            ],
        ], $form));
    }

    // POST /producto/editar
    public function editar()
    {
        $this->requireRole(['ADMIN']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('producto/index');
        }
        $id = (int) ($_POST['producto_id'] ?? 0);
        $d  = $this->leerCampos();

        if ($id <= 0 || !$this->productoModel->getById($id)) {
            $this->flash('error', 'El producto no existe.');
        } elseif ($msg = $this->validar($d)) {
            $this->flash('error', $msg);
        } elseif ($this->productoModel->existeCombinacionEnOtro($d['producto'], $d['precio'], $d['tipo'], $d['comision'], $id)) {
            $this->flash('error', 'Ya existe otro producto con ese producto, precio, tipo y comisión.');
        } else {
            $ok = $this->productoModel->update($id, $d);
            $this->flash($ok ? 'ok' : 'error', $ok ? 'Producto actualizado correctamente.' : 'No se pudo actualizar el producto.');
        }
        $this->volver();
    }

    // POST /producto/eliminar
    public function eliminar()
    {
        $this->requireRole(['ADMIN']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('producto/index');
        }
        $id = (int) ($_POST['producto_id'] ?? 0);

        if ($id <= 0 || !$this->productoModel->getById($id)) {
            $this->flash('error', 'El producto no existe.');
        } else {
            try {
                $this->productoModel->delete($id);
                $this->flash('ok', 'Producto eliminado correctamente.');
            } catch (PDOException $e) {
                $this->flash('error', 'No se puede eliminar: el producto está en uso.');
            }
        }
        $this->volver();
    }

    private function leerCampos()
    {
        return [
            'producto' => strtoupper(trim($_POST['producto'] ?? '')),
            'tipo'     => strtoupper(trim($_POST['tipo'] ?? '')),
            'precio'   => trim($_POST['precio'] ?? ''),
            'recarga'  => trim($_POST['recarga'] ?? ''),
            'comision' => trim($_POST['comision'] ?? ''),
        ];
    }

    // Devuelve el mensaje de error o '' si todo está bien
    private function validar(array $d)
    {
        if ($d['producto'] === '' || $d['tipo'] === '' || $d['precio'] === '' || $d['recarga'] === '' || $d['comision'] === '') {
            return 'Todos los campos son obligatorios.';
        }
        if (!in_array($d['producto'], ['PUNTO', 'PREPAGO', 'PORTABILIDAD'], true)) {
            return 'El producto debe ser PUNTO, PREPAGO o PORTABILIDAD.';
        }
        if (!in_array($d['tipo'], ['ESIM', 'PLANES DE RENTA', 'FISICA'], true)) {
            return 'El tipo debe ser ESIM, PLANES DE RENTA o FISICA.';
        }
        if (!is_numeric($d['precio']) || !is_numeric($d['recarga']) || !is_numeric($d['comision'])
            || $d['precio'] < 0 || $d['recarga'] < 0 || $d['comision'] < 0) {
            return 'Precio, recarga y comisión deben ser números válidos.';
        }
        return '';
    }

    private function flash($tipo, $msg)
    {
        $_SESSION['producto_flash'] = ['tipo' => $tipo, 'msg' => $msg];
    }

    // Vuelve al listado conservando búsqueda y página
    private function volver()
    {
        $q = trim($_POST['q'] ?? '');
        $p = max(1, (int) ($_POST['pagina'] ?? 1));
        header('Location: ' . url('producto/index&pagina=' . $p . ($q !== '' ? '&q=' . urlencode($q) : '')));
        exit;
    }

    // Valida y crea el producto a partir del POST
    private function crear()
    {
        $d = $this->leerCampos();
        $resultado = $d + ['error' => '', 'exito' => '', 'abrirModal' => false];

        if ($msg = $this->validar($d)) {
            $resultado['error'] = $msg;
            $resultado['abrirModal'] = true;
            return $resultado;
        }
        if ($this->productoModel->existeCombinacion($d['producto'], $d['precio'], $d['tipo'], $d['comision'])) {
            $resultado['error'] = 'Ya existe un producto con ese producto, precio, tipo y comisión.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }
        if (!$this->productoModel->create($d)) {
            $resultado['error'] = 'Ocurrió un error al crear el producto.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        $resultado['exito'] = 'Producto creado correctamente.';
        $resultado['producto'] = $resultado['tipo'] = $resultado['precio'] = $resultado['recarga'] = $resultado['comision'] = '';
        return $resultado;
    }
}
