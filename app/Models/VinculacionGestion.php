<?php
require_once __DIR__ . '/../Core/FiltroEstatus.php';
/**
 * Modelo VinculacionGestion: listados de la Gestión de vinculación (2º filtro de validación de pago).
 * Solo participan trámites REALIZADOS que pasaron el filtro de Movistar (ACTIVO + CORRIENTE).
 *   Pendientes  = gestion_vinculacion IS NULL
 *   Vinculado     = gestion_vinculacion VINCULADO (pasa a SNS)
 *   No vinculado  = gestion_vinculacion NO VINCULADO (se detiene; se vuelve a consultar con la API)
 */
class VinculacionGestion
{
    private $db;

    const OPCIONES = ['VINCULADO', 'NO VINCULADO'];

    /** Trámites que ya pasaron Movistar (entran a vinculación). */
    const COND_BASE = "estado = 'REALIZADA' AND " . FiltroEstatus::SQL;

    public function __construct()
    {
        $this->db = new Database();
    }

    private function filtro($tab, $buscar)
    {
        $porTab = [
            'vinculado'    => "gestion_vinculacion = 'VINCULADO'",
            'no_vinculado' => "gestion_vinculacion = 'NO VINCULADO'",
        ];
        $cond = [self::COND_BASE, $porTab[$tab] ?? 'gestion_vinculacion IS NULL'];   // por defecto: pendientes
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
        $orden = ($tab === 'pendientes') ? 'movistar_actualizado ASC, id ASC' : 'gestion_fecha_vinculacion DESC, id DESC';
        $this->db->query("SELECT id, compania_original, nombre_completo, asesor_nombre, plan_nombre, numero_asignado, numero_orden,
                                 movistar_actualizado, gestion_vinculacion, gestion_usuario_vinculacion, gestion_fecha_vinculacion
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
        $this->db->query("SELECT id, estado, nombre_completo, estatus_actual, estatus_pago, gestion_vinculacion
                          FROM solicitudes_pospago WHERE numero_asignado = :n");
        $this->db->bind(':n', $linea);
        return $this->db->resultSet();
    }

    /**
     * Trámites a revisar con la API (solo MOVISTAR; BAIT se gestiona manual): pendientes y los
     * NO VINCULADO (pueden vincularse después).
     * Devuelve id y línea, en el orden en que llegaron a vinculación.
     */
    public function porConsultarApi()
    {
        $this->db->query("SELECT id, numero_asignado FROM solicitudes_pospago
                          WHERE " . self::COND_BASE . " AND compania_original = 'MOVISTAR'
                            AND (gestion_vinculacion IS NULL OR gestion_vinculacion = 'NO VINCULADO')
                            AND numero_asignado IS NOT NULL AND numero_asignado <> ''
                          ORDER BY movistar_actualizado ASC, id ASC");
        return $this->db->resultSet();
    }

    /** Un trámite elegible para consultar en la API (solo MOVISTAR) o null. */
    public function elegibleApi($id)
    {
        $this->db->query("SELECT id, numero_asignado, nombre_completo, gestion_vinculacion FROM solicitudes_pospago
                          WHERE id = :id AND " . self::COND_BASE . " AND compania_original = 'MOVISTAR'
                            AND numero_asignado IS NOT NULL AND numero_asignado <> ''");
        $this->db->bind(':id', (int) $id);
        $r = $this->db->single();
        return $r ?: null;
    }

    /** Un trámite BAIT que ya pasó la Gestión de estatus (vinculación manual) o null. */
    public function elegibleManual($id)
    {
        $this->db->query("SELECT id, nombre_completo, gestion_vinculacion FROM solicitudes_pospago
                          WHERE id = :id AND " . self::COND_BASE . " AND compania_original = 'BAIT'");
        $this->db->bind(':id', (int) $id);
        $r = $this->db->single();
        return $r ?: null;
    }
}
