<?php
require_once __DIR__ . '/../Core/FiltroEstatus.php';
/**
 * Modelo GestionSns: gestión de la compañía telefónica (SNS) de las solicitudes de
 * Pospago que pasaron Movistar (ACTIVO + CORRIENTE) y vinculación (VINCULADO).
 */
class GestionSns
{
    private $db;

    const OPCIONES = ['MOVISTAR', 'AT&T', 'TELCEL', 'BAIT'];

    public function __construct()
    {
        $this->db = new Database();
    }

    /** $f: buscar, gestion ('' | 'SIN' | MOVISTAR | AT&T | TELCEL | BAIT) */
    public function getLista(array $f, $limit = 15, $offset = 0)
    {
        list($where, $params) = $this->filtro($f);
        // Primero las que faltan por gestionar y, entre ellas, las de pago más antiguo
        $this->db->query("SELECT id, compania_original, nombre_completo, telefono_contacto, numero_asignado, plan_nombre,
                                 asesor_nombre, gestion_fecha_vinculacion, compania_telefonica_sns, gestion_sns_usuario, gestion_sns_fecha
                          FROM solicitudes_pospago $where
                          ORDER BY (compania_telefonica_sns IS NULL) DESC, gestion_fecha_vinculacion ASC, id ASC
                          LIMIT " . (int) $limit . " OFFSET " . (int) $offset);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->resultSet();
    }

    public function contar(array $f)
    {
        list($where, $params) = $this->filtro($f);
        $this->db->query("SELECT COUNT(*) AS total FROM solicitudes_pospago $where");
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        $r = $this->db->single();
        return (int) ($r['total'] ?? 0);
    }

    private function filtro(array $f)
    {
        // Flujo: Realizada -> Movistar (ACTIVO + CORRIENTE) -> Vinculación (VINCULADO) -> SNS
        $cond   = ["estado = 'REALIZADA' AND " . FiltroEstatus::SQL . " AND gestion_vinculacion = 'VINCULADO'"];
        $params = [];

        $b = trim($f['buscar'] ?? '');
        if ($b !== '') {
            $cond[] = '(nombre_completo LIKE :q1 OR curp LIKE :q2 OR telefono_contacto LIKE :q3
                        OR numero_asignado LIKE :q4 OR id = :idn)';
            $params[':q1'] = '%' . $b . '%';
            $params[':q2'] = '%' . $b . '%';
            $params[':q3'] = '%' . $b . '%';
            $params[':q4'] = '%' . $b . '%';
            $params[':idn'] = (int) preg_replace('/\D/', '', $b);
        }

        $g = $f['gestion'] ?? '';
        if ($g === 'SIN') {
            $cond[] = 'compania_telefonica_sns IS NULL';
        } elseif (in_array($g, self::OPCIONES, true)) {
            $cond[] = 'compania_telefonica_sns = :g';
            $params[':g'] = $g;
        }
        return ['WHERE ' . implode(' AND ', $cond), $params];
    }

    /** Solicitud elegible (pasó Movistar y vinculación). */
    public function getElegible($id)
    {
        $this->db->query("SELECT id, compania_telefonica_sns, gestion_llamada FROM solicitudes_pospago
                          WHERE id = :id AND estado = 'REALIZADA' AND " . FiltroEstatus::SQL . " AND gestion_vinculacion = 'VINCULADO'");
        $this->db->bind(':id', (int) $id);
        return $this->db->single();
    }

    /** Guarda la gestión actual y deja registro en el historial. Devuelve gestion_sns_fecha o false. */
    public function guardar($id, $gestion, $usuarioId, $usuarioNombre)
    {
        $this->db->query("UPDATE solicitudes_pospago
                          SET compania_telefonica_sns = :g, gestion_sns_usuario = :u, gestion_sns_fecha = NOW()
                          WHERE id = :id AND estado = 'REALIZADA' AND " . FiltroEstatus::SQL . " AND gestion_vinculacion = 'VINCULADO'
                            AND gestion_llamada IS NULL");   // si ya se llamó, la compañía no cambia
        $this->db->bind(':g', $gestion);
        $this->db->bind(':u', $usuarioNombre);
        $this->db->bind(':id', (int) $id);
        if (!$this->db->execute() || $this->db->rowCount() < 1) {
            return false;
        }

        // El historial es complementario: si falla (p. ej. falta la tabla gestion_sns_log)
        // la gestión ya quedó guardada y no se interrumpe la respuesta.
        try {
            $this->db->query("INSERT INTO gestion_sns_log (solicitud_id, compania, usuario_id, usuario_nombre)
                              VALUES (:id, :g, :uid, :u)");
            $this->db->bind(':id', (int) $id);
            $this->db->bind(':g', $gestion);
            $this->db->bind(':uid', $usuarioId ? (int) $usuarioId : null);
            $this->db->bind(':u', $usuarioNombre);
            $this->db->execute();
        } catch (Exception $e) {
            error_log('gestion_sns_log: ' . $e->getMessage());
        }

        $this->db->query("SELECT gestion_sns_fecha FROM solicitudes_pospago WHERE id = :id");
        $this->db->bind(':id', (int) $id);
        $r = $this->db->single();
        return $r['gestion_sns_fecha'] ?? date('Y-m-d H:i:s');
    }
}
