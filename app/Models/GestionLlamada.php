<?php
require_once __DIR__ . '/../Core/FiltroEstatus.php';
/**
 * Modelo GestionLlamada: gestión de llamadas sobre solicitudes de Pospago
 * que pasaron Movistar, vinculación (VINCULADO) y SNS con compañía MOVISTAR.
 * Es el último filtro de validación de pago: el reporte de pago toma lo gestionado el día anterior
 * (fecha_gestion_llamada_pago) con resultado ACTIVA.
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
        $this->db->query("SELECT id, compania_original, nombre_completo, telefono_contacto, numero_asignado, plan_nombre,
                                 asesor_nombre, gestion_sns_fecha, gestion_llamada, usuario_gestion_llamada, fecha_gestion_llamada_pago
                          FROM solicitudes_pospago $where
                          ORDER BY (gestion_llamada IS NULL) DESC, gestion_sns_fecha ASC, id ASC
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
        $cond   = ["estado = 'REALIZADA' AND " . FiltroEstatus::SQL . " AND gestion_vinculacion = 'VINCULADO'", "compania_telefonica_sns = 'MOVISTAR'"];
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

    // ---------------------------------------------------------
    // Reporte de pago: lo gestionado en llamadas en un rango de fechas (por defecto, el día anterior)
    // con resultado ACTIVA (ACTIVA CONTESTO / ACTIVA NO CONTESTO) = se va a pagar.
    // ---------------------------------------------------------
    const PAGAN = ['ACTIVA_CONTESTO', 'ACTIVA_NO_CONTESTO'];

    private function condPago()
    {
        return "gestion_llamada IN ('ACTIVA_CONTESTO','ACTIVA_NO_CONTESTO')
                AND fecha_gestion_llamada_pago >= :d1 AND fecha_gestion_llamada_pago < DATE_ADD(:d2, INTERVAL 1 DAY)";
    }

    /** Detalle para el reporte de pago, gestionado entre $desde y $hasta (aaaa-mm-dd, inclusive). */
    public function paraPago($desde, $hasta)
    {
        $this->db->query("SELECT id, compania_original, nombre_completo, curp, telefono_contacto, numero_asignado, numero_orden, icc,
                                 asesor_nombre, plan_nombre, plan_precio, plan_comision, fecha_creacion, fecha_realizada,
                                 estatus_actual, estatus_pago, gestion_vinculacion, gestion_fecha_vinculacion,
                                 compania_telefonica_sns, gestion_llamada, usuario_gestion_llamada, fecha_gestion_llamada_pago
                          FROM solicitudes_pospago
                          WHERE " . $this->condPago() . "
                          ORDER BY asesor_nombre ASC, fecha_gestion_llamada_pago ASC, id ASC");
        $this->db->bind(':d1', $desde);
        $this->db->bind(':d2', $hasta);
        return $this->db->resultSet();
    }

    /** Resumen por vendedor del reporte de pago: total de planes y comisión. */
    public function resumenPagoPorVendedor($desde, $hasta)
    {
        $this->db->query("SELECT asesor_nombre,
                                 COUNT(*) AS planes,
                                 SUM(gestion_llamada = 'ACTIVA_CONTESTO')    AS activa_contesto,
                                 SUM(gestion_llamada = 'ACTIVA_NO_CONTESTO') AS activa_no_contesto,
                                 SUM(plan_precio)   AS total_planes,
                                 SUM(plan_comision) AS comision
                          FROM solicitudes_pospago
                          WHERE " . $this->condPago() . "
                          GROUP BY asesor_id, asesor_nombre
                          ORDER BY comision DESC, asesor_nombre ASC");
        $this->db->bind(':d1', $desde);
        $this->db->bind(':d2', $hasta);
        return $this->db->resultSet();
    }
    public function contarPago($desde, $hasta)
    {
        $this->db->query("SELECT COUNT(*) AS total FROM solicitudes_pospago WHERE " . $this->condPago());
        $this->db->bind(':d1', $desde);
        $this->db->bind(':d2', $hasta);
        $r = $this->db->single();
        return (int) ($r['total'] ?? 0);
    }

    /** Solicitud elegible (pasó Movistar, vinculación y SNS MOVISTAR). */
    public function getElegible($id)
    {
        $this->db->query("SELECT id, gestion_llamada FROM solicitudes_pospago
                          WHERE id = :id AND estado = 'REALIZADA' AND " . FiltroEstatus::SQL . " AND gestion_vinculacion = 'VINCULADO'
                            AND compania_telefonica_sns = 'MOVISTAR'");
        $this->db->bind(':id', (int) $id);
        return $this->db->single();
    }

    /** Guarda la gestión actual y deja registro en el historial. Devuelve fecha_gestion_llamada_pago o false. */
    public function guardar($id, $gestion, $usuarioId, $usuarioNombre)
    {
        $this->db->query("UPDATE solicitudes_pospago
                          SET gestion_llamada = :g, usuario_gestion_llamada = :u, fecha_gestion_llamada_pago = NOW()
                          WHERE id = :id AND estado = 'REALIZADA' AND " . FiltroEstatus::SQL . " AND gestion_vinculacion = 'VINCULADO'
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

        $this->db->query("SELECT fecha_gestion_llamada_pago FROM solicitudes_pospago WHERE id = :id");
        $this->db->bind(':id', (int) $id);
        $r = $this->db->single();
        return $r['fecha_gestion_llamada_pago'] ?? date('Y-m-d H:i:s');
    }
}
