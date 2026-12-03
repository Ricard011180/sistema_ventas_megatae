<?php
/**
 * AuthController
 * Maneja únicamente login y logout.
 * La gestión de usuarios (alta, listado) vive en UsuarioController.
 */
class AuthController extends Controller
{
    private $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = $this->model('Usuario');
    }

    // GET/POST /auth/login
    public function login()
    {
        // Si ya está logueado, mándalo directo a su panel
        if (!empty($_SESSION['usuario_id'])) {
            $this->redirect('dashboard/index');
        }

        $data = [
            'correo' => '',
            'error'  => '',
            'aviso'  => !empty($_GET['expirada'])
                ? 'Tu sesión se cerró por inactividad.'
                : '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo = trim($_POST['correo'] ?? '');
            $contrasena = $_POST['contrasena'] ?? '';

            $data['correo'] = $correo;

            if ($correo === '' || $contrasena === '') {
                $data['error'] = 'Debes ingresar correo y contraseña.';
            } else {
                $usuario = $this->usuarioModel->findByCorreo($correo);

                if ($usuario && password_verify($contrasena, $usuario['contrasena'])) {
                    // Credenciales correctas: creamos la sesión
                    session_regenerate_id(true);
                    $_SESSION['usuario_id'] = $usuario['usuario_id'];
                    $_SESSION['nombre']     = $usuario['nombre'] . ' ' . $usuario['apellido'];
                    $_SESSION['correo']     = $usuario['correo'];
                    $_SESSION['rol_id']     = $usuario['rol_id'];
                    $_SESSION['rol']        = $usuario['rol'];
                    $_SESSION['ultima_actividad'] = time();

                    $this->redirect('dashboard/index');
                } else {
                    $data['error'] = 'Correo o contraseña incorrectos.';
                }
            }
        }

        $this->view('auth/login', $data);
    }

    // /auth/logout            -> cierre normal
    // /auth/logout/expirada   -> cierre por inactividad (muestra aviso en el login)
    public function logout($motivo = '')
    {
        $_SESSION = [];
        session_destroy();
        $this->redirect($motivo === 'expirada' ? 'auth/login&expirada=1' : 'auth/login');
    }

    // GET /auth/keepalive[&tocar=1]  (lo usa assets/js/app.js)
    // Responde en JSON cuánto tiempo le queda a la sesión.
    //   tocar=1 -> el usuario estuvo activo: se renueva el tiempo.
    //   sin tocar -> solo consulta el estado (no renueva).
    public function keepalive()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $limite = self::limiteInactividad();
        $ahora = time();
        $ultima = $_SESSION['ultima_actividad'] ?? $ahora;

        if (empty($_SESSION['usuario_id']) || ($ahora - $ultima) > $limite) {
            if (!empty($_SESSION['usuario_id'])) {
                $_SESSION = [];
                session_destroy();
            }
            http_response_code(401);
            echo json_encode(['activa' => false]);
            exit;
        }

        if (($_GET['tocar'] ?? '') === '1') {
            $_SESSION['ultima_actividad'] = $ahora;
            $ultima = $ahora;
        }

        echo json_encode([
            'activa'   => true,
            'restante' => max(0, $limite - ($ahora - $ultima)),
        ]);
        exit;
    }
}