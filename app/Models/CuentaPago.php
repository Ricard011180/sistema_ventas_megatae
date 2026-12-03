<?php
/**
 * Modelo CuentaPago: cuentas destino del pago de una venta (tabla cuentas_pago).
 */
class CuentaPago
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    public function getActivas()
    {
        $this->db->query("SELECT cuenta_id, metodo, banco, cuenta, clabe, numero_deposito
                          FROM cuentas_pago
                          WHERE activo = 1
                          ORDER BY metodo, banco");
        return $this->db->resultSet();
    }

    public function getById($id)
    {
        $this->db->query("SELECT cuenta_id, metodo, banco, cuenta, clabe, numero_deposito
                          FROM cuentas_pago
                          WHERE cuenta_id = :id AND activo = 1");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    /** Texto legible: "SANTANDER · CUENTA 123 · CLABE 456" */
    public static function etiqueta(array $c)
    {
        $partes = [$c['banco']];
        if (!empty($c['cuenta']))          $partes[] = 'CUENTA ' . $c['cuenta'];
        if (!empty($c['clabe']))           $partes[] = 'CLABE ' . $c['clabe'];
        if (!empty($c['numero_deposito'])) $partes[] = 'NÚM. DEPÓSITO ' . $c['numero_deposito'];
        return implode(' · ', $partes);
    }
}
