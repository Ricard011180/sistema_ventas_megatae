<?php

/**
 * CRUD de usuarios (solo ADMIN)
 *  GET  usuario/index?q=&pagina=   -> listado paginado de 10 en 10
 *  POST usuario/index              -> crear
 *  POST usuario/editar             -> editar (contraseña opcional)
 *  POST usuario/eliminar           -> eliminar
 */
class UsuarioController extends Controller
{
    const POR_PAGINA = 10;

    private $usuarioModel;
    private $rolModel;

    public function __construct()
    {
        $this->requireRole(['ADMIN']);
        $this->usuarioModel = $this->model('Usuario');
        $this->rolModel = $this->model('Rol');
    }

    // GET /usuario/index -> tabla paginada   |   POST -> crear
    public function index()
    {
        $q = trim($_GET['q'] ?? '');

        $form = [
            'nombre' => '', 'apellido' => '', 'correo' => '', 'rol_id' => '',
            'error' => '', 'exito' => '', 'abrirModal' => false,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $form = array_merge($form, $this->crear());
        }

        $flash = $this->tomarFlash();
        if ($flash) {
            $form[$flash['tipo'] === 'ok' ? 'exito' : 'errorGeneral'] = $flash['msg'];
        }

        $total   = $this->usuarioModel->contar($q);
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina  = min(max(1, (int) ($_GET['pagina'] ?? 1)), $paginas);

        $this->view('usuario/usuarios', array_merge([
            'vistaActual' => 'usuarios',
            'usuarios'    => $this->usuarioModel->paginar(self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA, $q),
            'roles'       => $this->rolModel->getRoles(),
            'q'           => $q,
            'pg'          => [
                'pagina'  => $pagina,
                'paginas' => $paginas,
                'total'   => $total,
                'por'     => self::POR_PAGINA,
                'base'    => url('usuario/index') . ($q !== '' ? '&q=' . urlencode($q) : ''),
            ],
            'errorGeneral' => '',
            'miId'         => (int) ($_SESSION['usuario_id'] ?? 0),
        ], $form));
    }

    // POST /usuario/editar
    public function editar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('usuario/index');
        }

        $id         = (int) ($_POST['usuario_id'] ?? 0);
        $nombre     = trim($_POST['nombre'] ?? '');
        $apellido   = trim($_POST['apellido'] ?? '');
        $correo     = trim($_POST['correo'] ?? '');
        $rolId      = (int) ($_POST['rol_id'] ?? 0);
        $contrasena = $_POST['contrasena'] ?? '';
        $volver     = $this->urlVolver();

        $actual = $id > 0 ? $this->usuarioModel->findById($id) : null;
        if (!$actual) {
            $this->flash('error', 'El usuario no existe.');
            $this->irA($volver);
        }
        if ($nombre === '' || $apellido === '' || $correo === '' || $rolId <= 0) {
            $this->flash('error', 'Nombre, apellido, usuario y rol son obligatorios.');
            $this->irA($volver);
        }
        if ($this->usuarioModel->correoExisteEnOtro($correo, $id)) {
            $this->flash('error', 'Ese usuario (correo) ya lo tiene otra persona.');
            $this->irA($volver);
        }
        if ($contrasena !== '' && strlen($contrasena) < 4) {
            $this->flash('error', 'La contraseña nueva es muy corta.');
            $this->irA($volver);
        }

        // No dejar el sistema sin administradores
        $rolNuevo = $this->rolModel->getRolById($rolId);
        if (!$rolNuevo) {
            $this->flash('error', 'El rol no es válido.');
            $this->irA($volver);
        }
        if ($actual['rol'] === 'ADMIN' && $rolNuevo['rol'] !== 'ADMIN' && $this->usuarioModel->contarAdmins() <= 1) {
            $this->flash('error', 'No puedes quitar el rol al único ADMIN del sistema.');
            $this->irA($volver);
        }

        $ok = $this->usuarioModel->update($id, [
            'nombre' => $nombre, 'apellido' => $apellido, 'correo' => $correo,
            'rol_id' => $rolId, 'contrasena' => $contrasena,
        ]);
        $this->flash($ok ? 'ok' : 'error', $ok ? 'Usuario actualizado correctamente.' : 'No se pudo actualizar el usuario.');
        $this->irA($volver);
    }

    // POST /usuario/eliminar
    public function eliminar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('usuario/index');
        }

        $id     = (int) ($_POST['usuario_id'] ?? 0);
        $volver = $this->urlVolver();
        $u      = $id > 0 ? $this->usuarioModel->findById($id) : null;

        if (!$u) {
            $this->flash('error', 'El usuario no existe.');
        } elseif ($id === (int) ($_SESSION['usuario_id'] ?? 0)) {
            $this->flash('error', 'No puedes eliminar tu propio usuario.');
        } elseif ($u['rol'] === 'ADMIN' && $this->usuarioModel->contarAdmins() <= 1) {
            $this->flash('error', 'No puedes eliminar al único ADMIN del sistema.');
        } else {
            try {
                $this->usuarioModel->delete($id);
                $this->flash('ok', 'Usuario eliminado correctamente.');
            } catch (PDOException $e) {
                // Tiene registros ligados (ventas, solicitudes, etc.)
                $this->flash('error', 'No se puede eliminar: el usuario tiene registros asociados.');
            }
        }
        $this->irA($volver);
    }

    // Valida y crea el usuario a partir del POST
    private function crear()
    {
        $nombre     = trim($_POST['nombre'] ?? '');
        $apellido   = trim($_POST['apellido'] ?? '');
        $correo     = trim($_POST['correo'] ?? '');
        $rolId      = $_POST['rol_id'] ?? '';
        $contrasena = $_POST['contrasena'] ?? '';

        $resultado = [
            'nombre' => $nombre, 'apellido' => $apellido, 'correo' => $correo, 'rol_id' => $rolId,
            'error' => '', 'exito' => '', 'abrirModal' => false,
        ];

        if ($nombre === '' || $apellido === '' || $correo === '' || $rolId === '' || $contrasena === '') {
            $resultado['error'] = 'Todos los campos son obligatorios.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }
        if ($this->usuarioModel->correoExiste($correo)) {
            $resultado['error'] = 'Ese correo ya está registrado.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        $ok = $this->usuarioModel->create([
            'nombre' => $nombre, 'apellido' => $apellido, 'correo' => $correo,
            'contrasena' => $contrasena, 'rol_id' => $rolId,
        ]);
        if (!$ok) {
            $resultado['error'] = 'Ocurrió un error al crear el usuario.';
            $resultado['abrirModal'] = true;
            return $resultado;
        }

        $resultado['exito'] = 'Usuario creado correctamente.';
        $resultado['nombre'] = $resultado['apellido'] = $resultado['correo'] = $resultado['rol_id'] = '';
        return $resultado;
    }

    // ---- utilidades ----
    private function flash($tipo, $msg)
    {
        $_SESSION['usuario_flash'] = ['tipo' => $tipo, 'msg' => $msg];
    }

    private function tomarFlash()
    {
        $f = $_SESSION['usuario_flash'] ?? null;
        unset($_SESSION['usuario_flash']);
        return $f;
    }

    // Conserva búsqueda y página al volver al listado
    private function urlVolver()
    {
        $q = trim($_POST['q'] ?? '');
        $p = max(1, (int) ($_POST['pagina'] ?? 1));
        return 'usuario/index' . '&pagina=' . $p . ($q !== '' ? '&q=' . urlencode($q) : '');
    }

    private function irA($ruta)
    {
        header('Location: ' . url($ruta));
        exit;
    }
}
