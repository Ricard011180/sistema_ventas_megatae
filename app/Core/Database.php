<?php
/**
 * Clase Database
 * Maneja la conexión a MySQL con PDO y la ejecución de queries
 * preparadas de forma segura (previene inyección SQL).
 */
class Database
{
    private $host = DB_HOST;
    private $dbname = DB_NAME;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $charset = DB_CHARSET;

    private $dbh;      // Database Handler (PDO)
    private $stmt;      // Statement
    private $error;

    public function __construct()
    {
        $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";

        $options = [
            PDO::ATTR_PERSISTENT         => false,
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        try {
            $this->dbh = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (PDOException $e) {
            die('Error de conexión a la base de datos: ' . $e->getMessage());
        }
    }

    // Prepara la consulta
    public function query($sql)
    {
        $this->stmt = $this->dbh->prepare($sql);
    }

    // Vincula un valor a un parámetro
    public function bind($param, $value, $type = null)
    {
        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
    }

    // Ejecuta la sentencia preparada
    public function execute()
    {
        return $this->stmt->execute();
    }

    // Devuelve un arreglo de resultados
    public function resultSet()
    {
        $this->execute();
        return $this->stmt->fetchAll();
    }

    // Devuelve un único registro
    public function single()
    {
        $this->execute();
        return $this->stmt->fetch();
    }

    // Cantidad de filas afectadas
    public function rowCount()
    {
        return $this->stmt->rowCount();
    }

    // Último ID insertado
    public function lastInsertId()
    {
        return $this->dbh->lastInsertId();
    }
}
