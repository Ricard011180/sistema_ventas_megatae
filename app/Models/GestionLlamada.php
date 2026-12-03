<?php
/**
 * Modelo GestionLlamada: gestión de llamadas sobre solicitudes de Pospago
 * que ya tienen fecha_pago_movistar.
 */
class GestionLlamada
{
    private $db;

    const OPCIONES = ['CONTESTO', 'BUZON', 'NO_EXISTE', 'ACTIVA_CONTESTO', 'ACTIVA_NO_CONTESTO'];

    /** Etiquetas para mostrar. */
    public static function etiqueta($v)
    {
        return str_replace('_', ' ', (string) $v);
    }

    public function __construct()
    {
        $this->db = new Database();
    }

    /** $f: buscar, gestion ('' | 'SIN' | CONTESTO | BUZON | NO_EXISTE) */
    public function getLista(array $f, $limit = 15, $offset = 0)
    {
        list($where, $params) = $this->filtro($f);
        // Primero las que faltan por gestionar y, entre ellas, las de pago más antiguo
        $this->db->query("SELECT id, nombre_completo, telefono_contacto, numero_asignado, plan_nombre,
                                 asesor_nombre, fecha_pago_movistar, gestion_llamada, gestion_usuario, gestion_fecha
                          FROM solicitudes_pospago $where
                          ORDER BY (gestion_llamada IS NULL) DESC, fecha_pago_movistar ASC, id ASC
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
        // Flujo: Realizada -> Movistar -> Vinculación -> SNS -> Llamadas. Solo pasan a llamadas las gestionadas en SNS con compañía MOVISTAR
        $cond   = ["estado = 'REALIZADA'", 'fecha_pago_movistar IS NOT NULL', 'vinculacion IS NOT NULL',
                   "compania_telefonica_sns = 'MOVISTAR'"];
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
            $cond[] = 'gestion_llamada IS NULL';
        } elseif (in_array($g, self::OPCIONES, true)) {
            $cond[] = 'gestion_llamada = :g';
            $params[':g'] = $g;
        }
        return ['WHERE ' . implode(' AND ', $cond), $params];
    }

    /** Solicitud elegible (con fecha de pago de Movistar). */
    public function getElegible($id)
    {
        $this->db->query("SELECT id, gestion_llamada FROM solicitudes_pospago
                          WHERE id = :id AND estado = 'REALIZADA' AND fecha_pago_movistar IS NOT NULL AND vinculacion IS NOT NULL
                            AND compania_telefonica_sns = 'MOVISTAR'");
        $this->db->bind(':id', (int) $id);
        return $this->db->single();
    }

    /** Guarda la gestión actual y deja registro en el historial. Devuelve gestion_fecha o false. */
    public function guardar($id, $gestion, $usuarioId, $usuarioNombre)
    {
        $this->db->query("UPDATE solicitudes_pospago
                          SET gestion_llamada = :g, gestion_usuario = :u, gestion_fecha = NOW()
                          WHERE id = :id AND estado = 'REALIZADA' AND fecha_pago_movistar IS NOT NULL AND vinculacion IS NOT NULL
                            AND compania_telefonica_sns = 'MOVISTAR'
                            AND gestion_llamada IS NULL");   // una vez gestionada, queda bloqueada
        $this->db->bind(':g', $gestion);
        $this->db->bind(':u', $usuarioNombre);
        $this->db->bind(':id', (int) $id);
        if (!$this->db->execute() || $this->db->rowCount() < 1) {
            return false;
        }

        // El historial es complementario: si falla (p. ej. falta la tabla gestion_llamada_log)
        // la gestión ya quedó guardada y no se interrumpe la respuesta.
        try {
            $this->db->query("INSERT INTO gestion_llamada_log (solicitud_id, gestion, usuario_id, usuario_nombre)
                              VALUES (:id, :g, :uid, :u)");
            $this->db->bind(':id', (int) $id);
            $this->db->bind(':g', $gestion);
            $this->db->bind(':uid', $usuarioId ? (int) $usuarioId : null);
            $this->db->bind(':u', $usuarioNombre);
            $this->db->execute();
        } catch (Exception $e) {
            error_log('gestion_llamada_log: ' . $e->getMessage());
        }

        $this->db->query("SELECT gestion_fecha FROM solicitudes_pospago WHERE id = :id");
        $this->db->bind(':id', (int) $id);
        $r = $this->db->single();
        return $r['gestion_fecha'] ?? date('Y-m-d H:i:s');
    }
}
