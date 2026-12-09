<?php
/**
 * ControlSimExporter: copia un trámite Pospago REALIZADO a control_sim (otra base).
 *
 * - Se envía con o sin ICC (si no hay, va vacío). Solo exige el número asignado.
 * - Al capturarse / cambiarse el ICC después, se actualiza también en control_sim
 *   (ver alCambiarIcc()).
 * - Se envía UNA sola vez por solicitud (marca control_sim_enviado).
 * - Un fallo aquí nunca debe impedir guardar / marcar como Realizada: enviar() no lanza
 *   excepciones, devuelve un estado.
 */
class ControlSimExporter
{
    const ENVIADO   = 'ENVIADO';
    const YA        = 'YA_ENVIADO';
    const PENDIENTE = 'PENDIENTE';   // falta el número asignado
    const ACTUALIZADO = 'ACTUALIZADO';
    const SIN_FILA  = 'SIN_FILA';    // no se encontró el registro a actualizar en control_sim
    const NO_APLICA = 'NO_APLICA';   // no está REALIZADA o envío desactivado
    const ERROR     = 'ERROR';

    const COL_USUARIO_CAPTURA = 'usuario_captura';

    private $modelo;
    private $cfg;
    private $pdo;

    public function __construct($modeloSolicitud, $pdo = null)
    {
        $this->modelo = $modeloSolicitud;
        $archivo = __DIR__ . '/../config_control_sim.php';
        $this->cfg = is_file($archivo) ? require $archivo : ['activo' => false];
        $this->pdo = $pdo;   // inyectable para pruebas
    }

    /** Arma la fila destino. Devuelve [columna => valor]. */
    public function construirFila(array $s)
    {
        $fila = [];
        foreach ($this->cfg['columnas'] as $destino => $origen) {
            $v = $s[$origen] ?? null;
            $fila[$destino] = ($v === '' ? null : $v);
        }
        foreach ($this->cfg['fijos'] as $destino => $valor) {
            $fila[$destino] = $valor;
        }
        return $fila;
    }

    /**
     * $usuarioCaptura: nombre de quien guardó / marcó Realizada (columna usuario_captura).
     * @return array ['estado' => ..., 'detalle' => string]
     */
    public function enviar($solicitudId, $usuarioCaptura = null)
    {
        if (empty($this->cfg['activo'])) {
            return ['estado' => self::NO_APLICA, 'detalle' => 'Envío a control_sim desactivado.'];
        }

        $reclamado = false;
        try {
            $s = $this->modelo->getById($solicitudId);
            if (!$s || $s['estado'] !== 'REALIZADA') {
                return ['estado' => self::NO_APLICA, 'detalle' => 'La solicitud no está Realizada.'];
            }
            if (!empty($s['control_sim_enviado'])) {
                return ['estado' => self::YA, 'detalle' => 'Ya se había enviado.'];
            }
            if (!array_key_exists('control_sim_enviado', $s)) {
                return ['estado' => self::ERROR, 'detalle' => 'Falta ejecutar el SQL (columna control_sim_enviado).'];
            }

            if (empty($s['numero_asignado'])) {
                return ['estado' => self::PENDIENTE, 'detalle' => 'Falta el número asignado.'];
            }

            // Reserva atómica: evita doble envío por doble clic o dos usuarios a la vez
            if (!$this->modelo->reclamarControlSim($solicitudId)) {
                return ['estado' => self::YA, 'detalle' => 'Ya se había enviado.'];
            }
            $reclamado = true;

            $fila = $this->construirFila($s);
            $usuarioCaptura = trim((string) $usuarioCaptura);
            if ($usuarioCaptura !== '') {
                $fila[self::COL_USUARIO_CAPTURA] = $usuarioCaptura;
            }
            $this->insertar($fila);
            return ['estado' => self::ENVIADO, 'detalle' => 'Enviado a ' . $this->cfg['tabla'] . '.'];
        } catch (Throwable $e) {
            error_log('ControlSimExporter #' . $solicitudId . ': ' . $e->getMessage());
            if ($reclamado) {
                try { $this->modelo->liberarControlSim($solicitudId); } catch (Throwable $e2) { /* sin acción */ }
            }
            return ['estado' => self::ERROR, 'detalle' => $e->getMessage()];
        }
    }

    /** Columna destino cuyo origen es el campo indicado (o fijo con ese nombre). */
    private function colDe($origen)
    {
        $c = array_search($origen, $this->cfg['columnas'], true);
        if ($c === false) {
            throw new RuntimeException('La configuración de control_sim no mapea el campo ' . $origen . '.');
        }
        return $c;
    }

    /**
     * El ICC de un trámite cambió (carga de archivo de ICC o edición).
     *  - Ya enviado a control_sim -> se actualiza ahí también.
     *  - Realizada pero aún no enviada -> se envía completa.
     *  - Aún en revisión -> no aplica (viajará con el envío al marcar Realizada).
     * $anterior: ICC que tenía antes ('' / null si estaba vacío).
     */
    public function alCambiarIcc($solicitudId, $anterior, $nuevo)
    {
        if (empty($this->cfg['activo'])) {
            return ['estado' => self::NO_APLICA, 'detalle' => 'Envío a control_sim desactivado.'];
        }
        try {
            $s = $this->modelo->getById($solicitudId);
            if (!$s || $s['estado'] !== 'REALIZADA') {
                return ['estado' => self::NO_APLICA, 'detalle' => 'La solicitud no está Realizada.'];
            }
            if (!array_key_exists('control_sim_enviado', $s)) {
                return ['estado' => self::ERROR, 'detalle' => 'Falta ejecutar el SQL (columna control_sim_enviado).'];
            }
            if (empty($s['control_sim_enviado'])) {
                return $this->enviar($solicitudId);
            }
            if (empty($s['numero_asignado'])) {
                return ['estado' => self::PENDIENTE, 'detalle' => 'Falta el número asignado.'];
            }

            $cIcc = $this->colDe('icc');
            $cDn  = $this->colDe('numero_asignado');
            $cOrd = array_search('numero_orden', $this->cfg['columnas'], true);

            $sql = 'UPDATE ' . $this->ident($this->cfg['tabla'])
                 . ' SET ' . $this->ident($cIcc) . ' = :nuevo'
                 . ' WHERE ' . $this->ident($cDn) . ' = :dn';
            $params = [':nuevo' => ($nuevo === '' ? null : $nuevo), ':dn' => $s['numero_asignado']];
            foreach ($this->cfg['fijos'] as $col => $val) {
                if ($col === 'producto') {   // solo el registro de POSPAGO
                    $sql .= ' AND ' . $this->ident($col) . ' = :prod';
                    $params[':prod'] = $val;
                }
            }
            if ($cOrd !== false && !empty($s['numero_orden'])) {
                $sql .= ' AND ' . $this->ident($cOrd) . ' = :ord';
                $params[':ord'] = $s['numero_orden'];
            }
            if ($anterior === null || $anterior === '') {
                $sql .= ' AND (' . $this->ident($cIcc) . ' IS NULL OR ' . $this->ident($cIcc) . " = '')";
            } else {
                $sql .= ' AND ' . $this->ident($cIcc) . ' = :ant';
                $params[':ant'] = $anterior;
            }
            $st = $this->conexion()->prepare($sql);
            $st->execute($params);
            if ($st->rowCount() < 1) {
                return ['estado' => self::SIN_FILA, 'detalle' => 'No se encontró en control_sim el registro (línea ' . $s['numero_asignado'] . ') para actualizar su ICC.'];
            }
            return ['estado' => self::ACTUALIZADO, 'detalle' => 'ICC actualizado en control_sim.'];
        } catch (Throwable $e) {
            error_log('ControlSimExporter ICC #' . $solicitudId . ': ' . $e->getMessage());
            return ['estado' => self::ERROR, 'detalle' => $e->getMessage()];
        }
    }

    /**
     * Guarda en control_sim quién dio "Guardar" en el trámite (columna usuario_captura).
     * Solo aplica si el trámite ya se envió; si no, el nombre viaja con el envío.
     */
    public function registrarUsuarioCaptura($solicitudId, $usuario)
    {
        $usuario = trim((string) $usuario);
        if (empty($this->cfg['activo']) || $usuario === '') {
            return ['estado' => self::NO_APLICA, 'detalle' => ''];
        }
        try {
            $s = $this->modelo->getById($solicitudId);
            if (!$s || $s['estado'] !== 'REALIZADA' || empty($s['control_sim_enviado']) || empty($s['numero_asignado'])) {
                return ['estado' => self::NO_APLICA, 'detalle' => ''];
            }

            $cDn  = $this->colDe('numero_asignado');
            $cOrd = array_search('numero_orden', $this->cfg['columnas'], true);

            $sql = 'UPDATE ' . $this->ident($this->cfg['tabla'])
                 . ' SET ' . $this->ident(self::COL_USUARIO_CAPTURA) . ' = :usuario'
                 . ' WHERE ' . $this->ident($cDn) . ' = :dn';
            $params = [':usuario' => $usuario, ':dn' => $s['numero_asignado']];
            foreach ($this->cfg['fijos'] as $col => $val) {
                if ($col === 'producto') {   // solo el registro de POSPAGO
                    $sql .= ' AND ' . $this->ident($col) . ' = :prod';
                    $params[':prod'] = $val;
                }
            }
            if ($cOrd !== false && !empty($s['numero_orden'])) {
                $sql .= ' AND ' . $this->ident($cOrd) . ' = :ord';
                $params[':ord'] = $s['numero_orden'];
            }
            $st = $this->conexion()->prepare($sql);
            $st->execute($params);
            return ['estado' => self::ACTUALIZADO, 'detalle' => ''];
        } catch (Throwable $e) {
            error_log('ControlSimExporter usuario_captura #' . $solicitudId . ': ' . $e->getMessage());
            return ['estado' => self::ERROR, 'detalle' => $e->getMessage()];
        }
    }

    private function ident($n)
    {
        if (!preg_match('/^[\p{L}0-9_]{1,64}$/u', $n)) {
            throw new RuntimeException('Nombre de columna/tabla no válido en la configuración: ' . $n);
        }
        return '`' . $n . '`';
    }

    private function conexion()
    {
        if ($this->pdo) {
            return $this->pdo;
        }
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . $this->cfg['base'] . ';charset=utf8mb4';
        $this->pdo = new PDO(
            $dsn,
            $this->cfg['usuario'] !== null ? $this->cfg['usuario'] : DB_USER,
            $this->cfg['clave'] !== null ? $this->cfg['clave'] : DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_PERSISTENT => false]
        );
        return $this->pdo;
    }

    private function insertar(array $fila)
    {
        $cols = [];
        $params = [];
        $i = 0;
        foreach ($fila as $col => $valor) {
            $cols[] = $this->ident($col);
            $params[':p' . $i++] = $valor;
        }
        $sql = 'INSERT INTO ' . $this->ident($this->cfg['tabla'])
             . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_keys($params)) . ')';
        $st = $this->conexion()->prepare($sql);
        $st->execute($params);
    }
}
