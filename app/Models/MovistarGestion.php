<?php
/**
 * Modelo MovistarGestion: listados de la Gestión de Movistar (sobre solicitudes_pospago).
 */
class MovistarGestion
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    // ---------------------------------------------------------
    // Gestión de Movistar (pendientes / gestionadas)
    //   Solo participan los trámites en estado REALIZADA.
    //   Pendientes  = Realizada y sin fecha de pago de Movistar
    //   Gestionadas = Realizada y con fecha de pago de Movistar
    // ---------------------------------------------------------
    private function filtro($tab, $buscar)
    {
        $cond = ($tab === 'gestionadas')
            ? ["estado = 'REALIZADA'", 'fecha_pago_movistar IS NOT NULL']
            : ["estado = 'REALIZADA'", 'fecha_pago_movistar IS NULL'];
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
        $orden = ($tab === 'gestionadas') ? 'movistar_actualizado DESC, id DESC' : 'fecha_realizada ASC, id ASC';
        $this->db->query("SELECT id, nombre_completo, asesor_nombre, plan_nombre, numero_asignado, numero_orden,
                                 fecha_realizada, fecha_pago_movistar, comentarios_movistar, movistar_actualizado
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

    /** Solicitudes cuya línea coincide (para validar el archivo de Movistar). */
    public function porLinea($linea)
    {
        $this->db->query("SELECT id, estado, nombre_completo, fecha_pago_movistar, comentarios_movistar
                          FROM solicitudes_pospago WHERE numero_asignado = :n");
        $this->db->bind(':n', $linea);
        return $this->db->resultSet();
    }
}
