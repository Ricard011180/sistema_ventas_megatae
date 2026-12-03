<?php
/**
 * Modelo Rol
 * Corresponde a la tabla Roles (rol_id, rol)
 */
class Rol
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    // Devuelve todos los roles
    public function getRoles()
    {
        $this->db->query('SELECT rol_id, rol FROM Roles ORDER BY rol_id');
        return $this->db->resultSet();
    }

    // Busca un rol por su id
    public function getRolById($rolId)
    {
        $this->db->query('SELECT rol_id, rol FROM Roles WHERE rol_id = :rol_id');
        $this->db->bind(':rol_id', $rolId);
        return $this->db->single();
    }
}
