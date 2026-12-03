<?php
/**
 * Modelo Usuario
 * Corresponde a la tabla Usuarios
 * (usuario_id, nombre, apellido, correo, contrasena, fecha_creacion, rol_id)
 */
class Usuario
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    // Busca un usuario por correo (incluye el nombre del rol via JOIN)
    public function findByCorreo($correo)
    {
        $sql = "SELECT u.usuario_id, u.nombre, u.apellido, u.correo, u.contrasena,
                       u.fecha_creacion, u.rol_id, r.rol
                FROM Usuarios u
                INNER JOIN Roles r ON r.rol_id = u.rol_id
                WHERE u.correo = :correo
                LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':correo', $correo);
        return $this->db->single();
    }

    // Busca un usuario por id
    public function findById($usuarioId)
    {
        $sql = "SELECT u.usuario_id, u.nombre, u.apellido, u.correo,
                       u.fecha_creacion, u.rol_id, r.rol
                FROM Usuarios u
                INNER JOIN Roles r ON r.rol_id = u.rol_id
                WHERE u.usuario_id = :id
                LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':id', $usuarioId);
        return $this->db->single();
    }

    // Lista todos los usuarios (para el panel de ADMIN)
    public function getAll()
    {
        $sql = "SELECT u.usuario_id, u.nombre, u.apellido, u.correo,
                       u.fecha_creacion, r.rol
                FROM Usuarios u
                INNER JOIN Roles r ON r.rol_id = u.rol_id
                ORDER BY u.usuario_id DESC";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    // Crea un nuevo usuario. $data debe traer contrasena ya en texto plano
    // (aquí se encripta con password_hash antes de guardar).
    public function create($data)
    {
        $sql = "INSERT INTO Usuarios (nombre, apellido, correo, contrasena, rol_id)
                VALUES (:nombre, :apellido, :correo, :contrasena, :rol_id)";

        $this->db->query($sql);
        $this->db->bind(':nombre', $data['nombre']);
        $this->db->bind(':apellido', $data['apellido']);
        $this->db->bind(':correo', $data['correo']);
        $this->db->bind(':contrasena', password_hash($data['contrasena'], PASSWORD_BCRYPT));
        $this->db->bind(':rol_id', $data['rol_id']);

        return $this->db->execute();
    }

    // Verifica si un correo ya está registrado
    public function correoExiste($correo)
    {
        $this->db->query('SELECT usuario_id FROM Usuarios WHERE correo = :correo');
        $this->db->bind(':correo', $correo);
        $this->db->single();
        return $this->db->rowCount() > 0;
    }

    // ---------- CRUD del panel de ADMIN ----------

    // Condición de búsqueda (nombre, apellido, usuario o rol)
    private function filtroBusqueda($q)
    {
        return $q === '' ? '' : " WHERE (u.nombre LIKE :q1 OR u.apellido LIKE :q2 OR u.correo LIKE :q3 OR r.rol LIKE :q4)";
    }

    private function bindBusqueda($q)
    {
        if ($q === '') {
            return;
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        foreach (['q1', 'q2', 'q3', 'q4'] as $k) {
            $this->db->bind(':' . $k, $like);
        }
    }

    // Una página de usuarios (10 en 10)
    public function paginar($limite, $offset, $q = '')
    {
        $sql = "SELECT u.usuario_id, u.nombre, u.apellido, u.correo, u.fecha_creacion, u.rol_id, r.rol
                FROM Usuarios u
                INNER JOIN Roles r ON r.rol_id = u.rol_id"
             . $this->filtroBusqueda($q)
             . " ORDER BY u.usuario_id DESC LIMIT :limite OFFSET :offset";

        $this->db->query($sql);
        $this->bindBusqueda($q);
        $this->db->bind(':limite', (int) $limite);
        $this->db->bind(':offset', (int) $offset);
        return $this->db->resultSet();
    }

    public function contar($q = '')
    {
        $sql = "SELECT COUNT(*) AS total FROM Usuarios u INNER JOIN Roles r ON r.rol_id = u.rol_id"
             . $this->filtroBusqueda($q);
        $this->db->query($sql);
        $this->bindBusqueda($q);
        $f = $this->db->single();
        return (int) ($f['total'] ?? 0);
    }

    // Correo repetido en OTRO usuario (para editar)
    public function correoExisteEnOtro($correo, $exceptoId)
    {
        $this->db->query('SELECT usuario_id FROM Usuarios WHERE correo = :correo AND usuario_id <> :id LIMIT 1');
        $this->db->bind(':correo', $correo);
        $this->db->bind(':id', (int) $exceptoId);
        $this->db->single();
        return $this->db->rowCount() > 0;
    }

    // Actualiza datos del usuario. Si 'contrasena' viene vacía, no se cambia.
    public function update($id, $data)
    {
        $cambiaPass = !empty($data['contrasena']);
        $sql = "UPDATE Usuarios SET nombre = :nombre, apellido = :apellido, correo = :correo, rol_id = :rol_id"
             . ($cambiaPass ? ", contrasena = :contrasena" : "")
             . " WHERE usuario_id = :id";

        $this->db->query($sql);
        $this->db->bind(':nombre', $data['nombre']);
        $this->db->bind(':apellido', $data['apellido']);
        $this->db->bind(':correo', $data['correo']);
        $this->db->bind(':rol_id', (int) $data['rol_id']);
        if ($cambiaPass) {
            $this->db->bind(':contrasena', password_hash($data['contrasena'], PASSWORD_BCRYPT));
        }
        $this->db->bind(':id', (int) $id);
        return $this->db->execute();
    }

    public function delete($id)
    {
        $this->db->query('DELETE FROM Usuarios WHERE usuario_id = :id');
        $this->db->bind(':id', (int) $id);
        return $this->db->execute();
    }

    // Cuántos ADMIN hay (para no dejar el sistema sin administradores)
    public function contarAdmins()
    {
        $this->db->query("SELECT COUNT(*) AS total FROM Usuarios u INNER JOIN Roles r ON r.rol_id = u.rol_id WHERE r.rol = 'ADMIN'");
        $f = $this->db->single();
        return (int) ($f['total'] ?? 0);
    }
}
