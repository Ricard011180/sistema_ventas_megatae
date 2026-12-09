<?php
/**
 * Controlador base
 * Todos los controladores heredan de esta clase.
 */
abstract class Controller
{
    // Tiempo máximo SIN actividad antes de cerrar la sesión (en segundos).
    // 900 = 15 minutos. Para cambiarlo sin tocar este archivo, define
    // SESION_INACTIVIDAD en config.php (ej. define('SESION_INACTIVIDAD', 600);)
    const SESION_MAX_INACTIVIDAD = 900;

    public static function limiteInactividad()
    {
        return defined('SESION_INACTIVIDAD')
            ? max(60, (int) SESION_INACTIVIDAD)
            : self::SESION_MAX_INACTIVIDAD;
    }

    // Carga un modelo
    public function model($model)
    {
        require_once __DIR__ . '/../Models/' . $model . '.php';
        return new $model();
    }

    // Carga una vista con datos opcionales
    public function view($view, $data = [])
    {
        $viewFile = __DIR__ . '/../Views/' . $view . '.php';

        if (file_exists($viewFile)) {
            extract($data);
            require_once $viewFile;
        } else {
            die('Vista no encontrada: ' . $view);
        }
    }

    // Redirige a otra ruta interna (usa index.php?url=... siempre,
    // no depende de mod_rewrite ni de .htaccess)
    protected function redirect($path)
    {
        header('Location: ' . url($path));
        exit;
    }

    // Verifica que el usuario esté logueado
    // y que su sesión no haya expirado por inactividad.
    protected function requireLogin()
    {
        if (empty($_SESSION['usuario_id'])) {
            $this->redirect('auth/login');
        }

        $ahora = time();
        $ultima = $_SESSION['ultima_actividad'] ?? $ahora;

        if (($ahora - $ultima) > self::limiteInactividad()) {
            // Sesión vencida: se cierra y se avisa en el login
            $_SESSION = [];
            session_destroy();
            $this->redirect('auth/login&expirada=1');
        }

        $_SESSION['ultima_actividad'] = $ahora;
    }

    // ¿Es el usuario ENCARGADO_01? Tiene permisos reducidos en las gestiones de Pospago.
    protected function esEncargadoUno()
    {
        return ($_SESSION['rol'] ?? '') === 'ENCARGADO'
            && strcasecmp((string) ($_SESSION['correo'] ?? ''), 'ENCARGADO_01') === 0;
    }

    // Verifica que el usuario tenga uno de los roles permitidos
    protected function requireRole($rolesPermitidos = [])
    {
        $this->requireLogin();

        if (!in_array($_SESSION['rol'], $rolesPermitidos)) {
            // No tiene permiso: lo mandamos a su propio panel
            $this->redirect('dashboard/index');
        }
    }
}
