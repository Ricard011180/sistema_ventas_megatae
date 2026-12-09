<?php

/**
 * Configuración general de la aplicación.
 * Incluye base de datos, Cloudinary y API de vinculación.
 * El envío a control_sim se configura aparte en app/config_control_sim.php.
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

// ---- Cloudinary (Dashboard > Settings > API Keys) ----

define('CLOUDINARY', [
    'cloud_name' => 'TU_CLOUD_NAME',
    'api_key'    => 'TU_API_KEY',
    'api_secret' => 'TU_API_SECRET',
    'carpeta'    => 'ine_pospago',
]);

// ---- API de vinculación ----
define('VINCULACION_API', [
    'url'             => 'http://94.74.74.161:8010/api/v1/distribuidores/enrolamiento/{dn}',
    'api_key'         => '',
    'consumer_name'   => '',
    // Nombre de los headers en que viajan la API key y el consumerName
    'header_api_key'  => 'x-api-key',
    'header_consumer' => 'consumerName',
    'timeout'         => 15,   // segundos por consulta

    'campo'                => '',
    'valores_vinculado'    => ['true', '1', 'si', 'vinculado', 'vinculada', 'enrolado', 'enrolada', 'yes'],
    'valores_no_vinculado' => ['false', '0', 'no', 'no vinculado', 'no vinculada', 'desvinculado', 'no enrolado', 'not linked'],
    'http_no_vinculado'    => [404],   // códigos HTTP que significan "no vinculada"
]);
function url($path = '')
{
    return URLROOT . '/index.php?url=' . ltrim($path, '/');
}
