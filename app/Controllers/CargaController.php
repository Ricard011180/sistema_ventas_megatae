<?php
/**
 * CargaController: punto de entrada único de "Carga de archivo" (Pospago).
 * Redirige a la gestión elegida: vinculacion | icc (por defecto la primera permitida).
 */
class CargaController extends Controller
{
    public function __construct()
    {
        $this->requireRole(['ADMIN', 'CAPTURA', 'ENCARGADO']);
    }

    public function index($tipo = '')
    {
        $tipo = $tipo !== '' ? $tipo : (string) ($_GET['tipo'] ?? '');
        $rutas = ['icc' => 'icc/index'];
        if (!isset($rutas[$tipo])) {
            $tipo = key($rutas);   // la primera permitida para el rol
        }
        $this->redirect($rutas[$tipo]);
    }
}
