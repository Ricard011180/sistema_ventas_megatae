<?php
require_once __DIR__ . '/../Core/FiltroEstatus.php';
/**
 * Modelo MovistarGestion: listados de la Gestión de estatus (sobre solicitudes_pospago).
 * (Conserva el nombre de cuando solo se gestionaba Movistar.)
 */
class MovistarGestion
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    // ---------------------------------------------------------
    // Gestión de estatus (pendientes / gestionadas)
    //   Solo participan los trámites en estado REALIZADA.
    //   Gestionadas = pasan el filtro de estatus (ver FiltroEstatus): MOVISTAR ACTIVO + CORRIENTE, BAIT ACTIVO
    //   Pendientes  = todo lo demás: sin estatus o con otro estatus (no pasan)
    // ---------------------------------------------------------
    const COND_PASA = FiltroEstatus::SQL;

    private function filtro($tab, $buscar)
    {
        $cond = ($tab === 'gestionadas')
            ? ["estado = 'REALIZADA'", self::COND_PASA]
            : ["estado = 'REALIZADA'", 'NOT (' . self::COND_PASA . ' <=> 1)'];
        $params = [];
        $b = trim($buscar);
        if ($b !== '') {
            $cond[] = '(nombre_completo LIKE :q1 OR numero_asignado LIKE :q2 OR numero_orden LIKE :q3 OR icc LIKE :q4 OR id = :idn)';
            $params[':q1'] = '%' . $b . '%';
            $params[':q2'] = '%' . $b . '%';
            $params[':q3'] = '%' . $b . '%';
            $params[':q4'] = '%' . $b . '%';
            $params[':idn'] = (int) preg_replace('/\D/', '', $b);
        }
        return ['WHERE ' . implode(' AND ', $cond), $params];
    }

    public function getLista($tab, $buscar, $limit, $offset)
    {
        list($where, $params) = $this->filtro($tab, $buscar);
        $orden = ($tab === 'gestionadas') ? 'movistar_actualizado DESC, id DESC' : 'fecha_realizada ASC, id ASC';
        $this->db->query("SELECT id, compania_original, nombre_completo, asesor_nombre, plan_nombre, numero_asignado, numero_orden, icc,
                                 fecha_realizada, estatus_actual, estatus_pago, movistar_actualizado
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

    /** Solicitudes cuya línea coincide (archivo de MOVISTAR: se relaciona por numero_asignado). */
    public function porLinea($linea)
    {
        $this->db->query("SELECT id, compania_original, estado, nombre_completo, estatus_actual, estatus_pago
                          FROM solicitudes_pospago WHERE numero_asignado = :n");
        $this->db->bind(':n', $linea);
        return $this->db->resultSet();
    }

    /** Solicitudes cuyo ICC coincide (archivo de BAIT: se relaciona por ICC). */
    public function porIcc($icc)
    {
        $this->db->query("SELECT id, compania_original, estado, nombre_completo, estatus_actual, estatus_pago
                          FROM solicitudes_pospago WHERE icc = :i");
        $this->db->bind(':i', $icc);
        return $this->db->resultSet();
    }
}
