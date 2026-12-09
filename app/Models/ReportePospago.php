<?php
/**
 * Modelo ReportePospago: consultas del reporte de Pospago (resumen por vendedor + detalle)
 * y del resumen de eSIM para el panel. Solo lectura.
 *
 * Filtros (todos opcionales): fecha_desde, fecha_hasta (sobre fecha_creacion),
 * estado (REVISION/REALIZADA/RECHAZADA), tipo_tramite (PORTABILIDAD/PREPAGO), asesor_id.
 */
class ReportePospago
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    private function condiciones(array $f)
    {
        $c = ['1=1'];
        $p = [];
        if (!empty($f['fecha_desde'])) { $c[] = 'fecha_creacion >= :fd'; $p[':fd'] = $f['fecha_desde']; }
        if (!empty($f['fecha_hasta'])) { $c[] = 'fecha_creacion <= :fh'; $p[':fh'] = $f['fecha_hasta']; }
        if (!empty($f['estado']))      { $c[] = 'estado = :es';          $p[':es'] = $f['estado']; }
        if (!empty($f['tipo_tramite'])){ $c[] = 'tipo_tramite = :tt';    $p[':tt'] = $f['tipo_tramite']; }
        if (!empty($f['asesor_id']))   { $c[] = 'asesor_id = :ai';       $p[':ai'] = (int) $f['asesor_id']; }
        return [implode(' AND ', $c), $p];
    }

    private function ejecutar($sql, array $p)
    {
        $this->db->query($sql);
        foreach ($p as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->resultSet();
    }

    /** Una fila por vendedor con conteos por estado, exitosas y comisión (solo Realizadas). */
    public function porVendedor(array $f)
    {
        list($w, $p) = $this->condiciones($f);
        $exitosa = "estado = 'REALIZADA' AND compania_telefonica_sns = 'MOVISTAR'
                    AND gestion_llamada IN ('ACTIVA_CONTESTO','ACTIVA_NO_CONTESTO')";
        return $this->ejecutar("SELECT asesor_nombre,
                    COUNT(*) AS total,
                    SUM(estado = 'REVISION')  AS revision,
                    SUM(estado = 'REALIZADA') AS realizadas,
                    SUM(estado = 'RECHAZADA') AS rechazadas,
                    SUM($exitosa) AS exitosas,
                    SUM(CASE WHEN estado = 'REALIZADA' THEN plan_comision ELSE 0 END) AS comision
                FROM solicitudes_pospago WHERE $w
                GROUP BY asesor_id, asesor_nombre
                ORDER BY total DESC", $p);
    }

    /** Una fila por solicitud. */
    public function detalle(array $f)
    {
        list($w, $p) = $this->condiciones($f);
        return $this->ejecutar("SELECT id, fecha_creacion, estado, asesor_nombre, nombre_completo, curp, correo,
                    telefono_contacto, tipo_tramite, tipo_sim, icc, plan_nombre, plan_precio, plan_comision,
                    numero_a_portar, numero_asignado, numero_orden, motivo_rechazo, fecha_rechazo,
                    usuario_realizada, fecha_realizada, estatus_actual, estatus_pago, gestion_vinculacion,
                    compania_telefonica_sns, gestion_llamada, fecha_gestion_llamada_pago
                FROM solicitudes_pospago WHERE $w
                ORDER BY fecha_creacion DESC, id DESC", $p);
    }

    public function vendedores()
    {
        return $this->ejecutar("SELECT DISTINCT asesor_id, asesor_nombre FROM solicitudes_pospago
                                WHERE asesor_id IS NOT NULL ORDER BY asesor_nombre", []);
    }

    /**
     * Resumen de eSIM por vendedor para el panel: pendientes (incluye POR_VALIDAR),
     * exitosas y rechazadas, por fecha de venta (fecha_registro_venta).
     */
    public function esimPorVendedor($desde = '', $hasta = '')
    {
        $c = ["asesor IS NOT NULL", "asesor <> ''", "estatus <> 'DISPONIBLE'"];
        $p = [];
        if ($desde !== '') { $c[] = 'DATE(fecha_registro_venta) >= :d'; $p[':d'] = $desde; }
        if ($hasta !== '') { $c[] = 'DATE(fecha_registro_venta) <= :h'; $p[':h'] = $hasta; }
        return $this->ejecutar("SELECT asesor,
                    COUNT(*) AS total,
                    SUM(estatus IN ('PENDIENTE','POR_VALIDAR')) AS pendientes,
                    SUM(estatus = 'EXITOSO')  AS exitosas,
                    SUM(estatus = 'RECHAZADO') AS rechazadas
                FROM chip_esim WHERE " . implode(' AND ', $c) . "
                GROUP BY asesor ORDER BY total DESC", $p);
    }
}
