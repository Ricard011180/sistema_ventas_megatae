<?php
/**
 * Modelo Producto
 * Corresponde a la tabla producto (producto_id, producto, precio,
 * recarga, comision, tipo). Se usa para llenar el select del
 * formulario de venta y traer precio/recarga/comisión ya asignados.
 *
 * tipo puede ser 'ESIM' o 'FISICA'.
 */
class Producto
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    // Productos de un tipo (por ejemplo 'ESIM') para el select del formulario
    public function getByTipo($tipo)
    {
        $sql = "SELECT producto_id, producto, precio, recarga, comision, tipo
                FROM producto
                WHERE tipo = :tipo
                ORDER BY producto";

        $this->db->query($sql);
        $this->db->bind(':tipo', $tipo);
        return $this->db->resultSet();
    }

    // Un producto puntual por id (para tomar precio/recarga/comisión
    // desde el servidor al registrar la venta, sin confiar en el cliente)
    public function getById($productoId)
    {
        $sql = "SELECT producto_id, producto, precio, recarga, comision, tipo
                FROM producto
                WHERE producto_id = :id";

        $this->db->query($sql);
        $this->db->bind(':id', $productoId);
        return $this->db->single();
    }

    // (Se conserva por compatibilidad) Busca por producto + precio + tipo.
    public function buscarPorProductoYPrecio($producto, $precio, $tipo = 'ESIM')
    {
        $sql = "SELECT producto_id, producto, precio, recarga, comision, tipo
                FROM producto
                WHERE producto = :producto AND precio = :precio AND tipo = :tipo
                LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':producto', $producto);
        $this->db->bind(':precio', $precio);
        $this->db->bind(':tipo', $tipo);
        return $this->db->single();
    }

    // NUEVO: busca el producto exacto por producto + precio + comisión + tipo
    // (ESIM / FISICA). Usado por StockController al cargar el CSV para
    // resolver la recarga automáticamente.
    public function buscarPorProductoPrecioComision($producto, $precio, $comision, $tipo)
    {
        $sql = "SELECT producto_id, producto, precio, recarga, comision, tipo
                FROM producto
                WHERE producto = :producto
                  AND precio = :precio
                  AND comision = :comision
                  AND tipo = :tipo
                LIMIT 1";

        $this->db->query($sql);
        $this->db->bind(':producto', $producto);
        $this->db->bind(':precio', $precio);
        $this->db->bind(':comision', $comision);
        $this->db->bind(':tipo', $tipo);
        return $this->db->single();
    }

    // Listado completo para el panel de catálogo (ADMIN / ENCARGADO)
    public function getAll()
    {
        $sql = "SELECT producto_id, producto, precio, recarga, comision, tipo
                FROM producto
                ORDER BY tipo, producto, precio, comision";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    // Evita dar de alta la misma combinación dos veces.
    // Si se pasa $comision, la combinación es producto+precio+comisión+tipo
    // (permite tener el mismo producto y precio con distinta comisión).
    // Si no se pasa, se valida solo producto+precio+tipo (comportamiento anterior).
    public function existeCombinacion($producto, $precio, $tipo, $comision = null)
    {
        $sql = 'SELECT producto_id FROM producto
                WHERE producto = :producto AND precio = :precio AND tipo = :tipo';
        if ($comision !== null) {
            $sql .= ' AND comision = :comision';
        }

        $this->db->query($sql);
        $this->db->bind(':producto', $producto);
        $this->db->bind(':precio', $precio);
        $this->db->bind(':tipo', $tipo);
        if ($comision !== null) {
            $this->db->bind(':comision', $comision);
        }
        $this->db->single();
        return $this->db->rowCount() > 0;
    }

    // Da de alta un producto en el catálogo
    public function create($data)
    {
        $sql = "INSERT INTO producto (producto, precio, recarga, comision, tipo)
                VALUES (:producto, :precio, :recarga, :comision, :tipo)";

        $this->db->query($sql);
        $this->db->bind(':producto', $data['producto']);
        $this->db->bind(':precio', $data['precio']);
        $this->db->bind(':recarga', $data['recarga']);
        $this->db->bind(':comision', $data['comision']);
        $this->db->bind(':tipo', $data['tipo']);

        return $this->db->execute();
    }

    // ---------- CRUD del catálogo ----------

    private function filtroBusqueda($q)
    {
        return $q === '' ? '' : " WHERE (producto LIKE :q1 OR tipo LIKE :q2)";
    }

    private function bindBusqueda($q)
    {
        if ($q === '') {
            return;
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $this->db->bind(':q1', $like);
        $this->db->bind(':q2', $like);
    }

    // Una página del catálogo (10 en 10)
    public function paginar($limite, $offset, $q = '')
    {
        $sql = "SELECT producto_id, producto, precio, recarga, comision, tipo FROM producto"
             . $this->filtroBusqueda($q)
             . " ORDER BY tipo, producto, precio, comision LIMIT :limite OFFSET :offset";
        $this->db->query($sql);
        $this->bindBusqueda($q);
        $this->db->bind(':limite', (int) $limite);
        $this->db->bind(':offset', (int) $offset);
        return $this->db->resultSet();
    }

    public function contar($q = '')
    {
        $this->db->query("SELECT COUNT(*) AS total FROM producto" . $this->filtroBusqueda($q));
        $this->bindBusqueda($q);
        $f = $this->db->single();
        return (int) ($f['total'] ?? 0);
    }

    // ¿Existe la misma combinación en OTRO producto? (para editar)
    public function existeCombinacionEnOtro($producto, $precio, $tipo, $comision, $exceptoId)
    {
        $this->db->query('SELECT producto_id FROM producto
                          WHERE producto = :producto AND precio = :precio AND tipo = :tipo
                            AND comision = :comision AND producto_id <> :id LIMIT 1');
        $this->db->bind(':producto', $producto);
        $this->db->bind(':precio', $precio);
        $this->db->bind(':tipo', $tipo);
        $this->db->bind(':comision', $comision);
        $this->db->bind(':id', (int) $exceptoId);
        $this->db->single();
        return $this->db->rowCount() > 0;
    }

    public function update($id, $data)
    {
        $this->db->query('UPDATE producto SET producto = :producto, precio = :precio, recarga = :recarga,
                                 comision = :comision, tipo = :tipo
                          WHERE producto_id = :id');
        $this->db->bind(':producto', $data['producto']);
        $this->db->bind(':precio', $data['precio']);
        $this->db->bind(':recarga', $data['recarga']);
        $this->db->bind(':comision', $data['comision']);
        $this->db->bind(':tipo', $data['tipo']);
        $this->db->bind(':id', (int) $id);
        return $this->db->execute();
    }

    public function delete($id)
    {
        $this->db->query('DELETE FROM producto WHERE producto_id = :id');
        $this->db->bind(':id', (int) $id);
        return $this->db->execute();
    }
}