<?php
/**
 * Modelo VinculacionGestion: listados de la Gestión de vinculación.
 * Solo participan trámites REALIZADOS y ya gestionados por Movistar (con fecha de pago).
 *   Pendientes  = vinculacion IS NULL
 *   Gestionadas = vinculacion con valor (VINCULADA / DESVINCULADO)
 */
class VinculacionGestion
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    private function filtro($tab, $buscar)
    {
        $cond = ["estado = 'REALIZADA'", 'fecha_pago_movistar IS NOT NULL',
                 ($tab === 'gestionadas') ? 'vinculacion IS NOT NULL' : 'vinculacion IS NULL'];
        $params = [];
        $b = trim($buscar);
        if ($b !== '') {
            $cond[] = '(nombre_completo LIKE :q1 OR numero_asignado LIKE :q2 OR numero_orden LIKE :q3 OR id = :idn)';
            $params[':q1'] = '%' . $b . '%';
            $params[':q2'] = '%' . $b . '%';
            $params[':q3'] = '%' . $b . '%';
            $params[':idn'] = (int) preg_replace('/\D/', '', $b);
        }
        return ['WHERE ' . implode(' AND ', $cond), $params];
    }

    public function getLista($tab, $buscar, $limit, $offset)
    {
        list($where, $params) = $this->filtro($tab, $buscar);
        $orden = ($tab === 'gestionadas') ? 'vinculacion_fecha DESC, id DESC' : 'fecha_pago_movistar ASC, id ASC';
        $this->db->query("SELECT id, nombre_completo, asesor_nombre, plan_nombre, numero_asignado, numero_orden,
                                 fecha_pago_movistar, vinculacion, vinculacion_usuario, vinculacion_fecha
                          FROM solicitudes_pospago $where
                          ORDER BY $orden
                          LIMIT " . (int) $limit . " OFFSET " . (int) $offset);
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        return $this->db->resultSet();
    }

    public function contar($tab, $buscar = '')
    {
        list($where, $params) = $this->filtro($tab, $buscar);
        $this->db->query("SELECT COUNT(*) AS total FROM solicitudes_pospago $where");
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        $r = $this->db->single();
        return (int) ($r['total'] ?? 0);
    }

    /** Solicitudes cuya línea coincide (para validar el archivo de vinculación). */
    public function porLinea($linea)
    {
        $this->db->query("SELECT id, estado, nombre_completo, fecha_pago_movistar, vinculacion
                          FROM solicitudes_pospago WHERE numero_asignado = :n");
        $this->db->bind(':n', $linea);
        return $this->db->resultSet();
    }
}
