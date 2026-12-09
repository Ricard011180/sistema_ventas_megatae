<?php
/**
 * Modelo PlanPospago: catálogo configurable de planes (tabla planes_pospago).
 */
class PlanPospago
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    public function getActivos()
    {
        $this->db->query("SELECT plan_id, compania, nombre, tipo_tramite, datos, precio_mensual, comision
                          FROM planes_pospago
                          WHERE activo = 1
                          ORDER BY compania, orden, plan_id");
        return $this->db->resultSet();
    }

    public function getById($id)
    {
        $this->db->query("SELECT plan_id, compania, nombre, tipo_tramite, datos, precio_mensual, comision
                          FROM planes_pospago
                          WHERE plan_id = :id AND activo = 1");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }
}
