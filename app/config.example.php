<?php
/**
 * Configuración general de la aplicación
 */

// ---- Base de datos ----
define('DB_HOST', 'localhost');
define('DB_NAME', 'nombre_de_tu_base');
define('DB_USER', 'root');
define('DB_PASS', '');            // contraseña de MySQL
define('DB_CHARSET', 'utf8mb4');
define('SESION_INACTIVIDAD', 600);

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
define('URLROOT', rtrim($scriptDir, '/'));

// ---- Nombre de la app ----
define('SITENAME', 'Sistema Ventas');

function url($path = '')
{
    return URLROOT . '/index.php?url=' . ltrim($path, '/');
}
