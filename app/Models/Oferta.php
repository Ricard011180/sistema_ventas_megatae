<?php
/**
 * Modelo Oferta
 * Corresponde a la tabla ofertas (imágenes/ofertas comerciales).
 * Las sube ENCARGADO (o ADMIN) y las ve VENDEDOR en su panel.
 */
class Oferta
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    // Solo las activas, para mostrar en el panel del vendedor
    public function getActivas()
    {
        $sql = "SELECT oferta_id, titulo, imagen, creado_por, fecha_creacion
                FROM ofertas
                WHERE activo = 1
                ORDER BY fecha_creacion DESC";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    // Todas (activas e inactivas), para el panel de administración
    public function getAll()
    {
        $sql = "SELECT oferta_id, titulo, imagen, creado_por, fecha_creacion, activo
                FROM ofertas
                ORDER BY fecha_creacion DESC";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    public function getById($id)
    {
        $this->db->query('SELECT oferta_id, titulo, imagen, creado_por, fecha_creacion, activo FROM ofertas WHERE oferta_id = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function create($data)
    {
        $sql = "INSERT INTO ofertas (titulo, imagen, creado_por)
                VALUES (:titulo, :imagen, :creado_por)";

        $this->db->query($sql);
        $this->db->bind(':titulo', $data['titulo']);
        $this->db->bind(':imagen', $data['imagen']);
        $this->db->bind(':creado_por', $data['creado_por']);

        return $this->db->execute();
    }

    // Activa/desactiva sin borrar el registro ni el archivo
    public function toggleActivo($id)
    {
        $this->db->query('UPDATE ofertas SET activo = NOT activo WHERE oferta_id = :id');
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function delete($id)
    {
        $this->db->query('DELETE FROM ofertas WHERE oferta_id = :id');
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }
}
