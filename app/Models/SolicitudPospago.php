<?php
require_once __DIR__ . '/../Core/FiltroEstatus.php';
/**
 * Modelo SolicitudPospago (tabla solicitudes_pospago).
 */
class SolicitudPospago
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    // ---------------------------------------------------------
    // Asesores
    // ---------------------------------------------------------
    public function getVendedores()
    {
        $this->db->query("SELECT u.usuario_id, u.nombre, u.apellido
                          FROM Usuarios u
                          INNER JOIN Roles r ON r.rol_id = u.rol_id
                          WHERE r.rol = 'VENDEDOR'
                          ORDER BY u.nombre, u.apellido");
        return $this->db->resultSet();
    }

    public function getVendedorPorId($id)
    {
        $this->db->query("SELECT u.usuario_id, u.nombre, u.apellido
                          FROM Usuarios u
                          INNER JOIN Roles r ON r.rol_id = u.rol_id
                          WHERE r.rol = 'VENDEDOR' AND u.usuario_id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    // ---------------------------------------------------------
    // Alta
    // ---------------------------------------------------------
    /** Inserta la solicitud (estado REVISION) y devuelve el id nuevo, o false. */
    public function create(array $d)
    {
        $campos = [
            'asesor_id', 'asesor_nombre', 'nombre_completo', 'estado_nacimiento', 'fecha_nacimiento', 'curp',
            'correo', 'telefono_contacto',
            'ine_calle', 'ine_numero', 'ine_mz', 'ine_lt', 'ine_colonia', 'ine_municipio',
            'ine_estado', 'ine_cp', 'ine_ocr',
            'compania_original', 'tipo_sim', 'modelo_equipo', 'imei',
            'entrega_calle', 'entrega_numero', 'entrega_mz', 'entrega_lt',
            'entrega_colonia', 'entrega_municipio', 'entrega_estado', 'entrega_cp',
            'entrega_entre_calle1', 'entrega_entre_calle2', 'entrega_referencias',
            'tipo_tramite', 'plan_id', 'plan_nombre', 'plan_precio', 'plan_comision',
            'numero_a_portar', 'nip', 'numero_asignado',
            'ine_frente_public_id', 'ine_frente_version', 'ine_frente_formato',
            'ine_reverso_public_id', 'ine_reverso_version', 'ine_reverso_formato',
            'comprobante_estado', 'comprobante_public_id', 'comprobante_version',
            'comprobante_formato', 'fecha_creacion', 'icc',
        ];

        $cols = implode(', ', $campos);
        $vals = ':' . implode(', :', $campos);

        $this->db->query("INSERT INTO solicitudes_pospago ($cols, estado, comprobante_fecha)
                          VALUES ($vals, 'REVISION',
                                  " . (!empty($d['comprobante_public_id']) ? 'NOW()' : 'NULL') . ")");
        foreach ($campos as $c) {
            $v = $d[$c] ?? null;
            $this->db->bind(':' . $c, ($v === '' ? null : $v));
        }

        if (!$this->db->execute()) {
            return false;
        }
        return (int) $this->db->lastInsertId();
    }

    // ---------------------------------------------------------
    // Lectura
    // ---------------------------------------------------------
    public function getById($id)
    {
        $this->db->query("SELECT * FROM solicitudes_pospago WHERE id = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    /**
     * Listado resumido.
     * $filtros: buscar (nombre/CURP/ID), estado (REVISION|REALIZADA), asesor_id
     */
    public function getLista(array $filtros, $limit = 10, $offset = 0)
    {
        list($where, $params) = $this->filtro($filtros);
        $this->db->query("SELECT id, compania_original, fecha_creacion, nombre_completo, asesor_nombre, estado,
                                 comprobante_estado, tipo_tramite, plan_nombre, tipo_sim,
                                 motivo_rechazo, fecha_reproceso,
                                 numero_asignado
                          FROM solicitudes_pospago $where
                          ORDER BY id DESC
                          LIMIT " . (int) $limit . " OFFSET " . (int) $offset);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->resultSet();
    }

    public function contar(array $filtros)
    {
        list($where, $params) = $this->filtro($filtros);
        $this->db->query("SELECT COUNT(*) AS total FROM solicitudes_pospago $where");
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        $fila = $this->db->single();
        return (int) ($fila['total'] ?? 0);
    }

    private function filtro(array $f)
    {
        $cond   = [];
        $params = [];

        $buscar = trim($f['buscar'] ?? '');
        if ($buscar !== '') {
            $idNum = (int) preg_replace('/\D/', '', $buscar);
            $cond[] = '(nombre_completo LIKE :q1 OR curp LIKE :q2 OR id = :idn OR numero_asignado LIKE :q3)';
            $params[':q1']  = '%' . $buscar . '%';
            $params[':q2']  = '%' . $buscar . '%';
            $params[':idn'] = $idNum;
            // Número asignado: se busca solo con los dígitos (ignora espacios/guiones)
            $digitos = preg_replace('/\D/', '', $buscar);
            $params[':q3'] = '%' . ($digitos !== '' ? $digitos : $buscar) . '%';
        }
        if (!empty($f['estado']) && in_array($f['estado'], ['REVISION', 'REALIZADA', 'RECHAZADA'], true)) {
            $cond[] = 'estado = :estado';
            $params[':estado'] = $f['estado'];
        }
        if (!empty($f['asesor_id'])) {
            $cond[] = 'asesor_id = :asesor';
            $params[':asesor'] = (int) $f['asesor_id'];
        }
        return [$cond ? 'WHERE ' . implode(' AND ', $cond) : '', $params];
    }

    // ---------------------------------------------------------
    // Comprobante de pago
    // ---------------------------------------------------------
    /**
     * Guarda el comprobante. SOLO SE CARGA UNA VEZ: únicamente si sigue PENDIENTE
     * (sin comprobante previo) y, si se indica, si pertenece al asesor.
     */
    public function guardarComprobante($id, array $img, $asesorId = null)
    {
        $sql = "UPDATE solicitudes_pospago
                SET comprobante_estado = 'RECIBIDO',
                    comprobante_public_id = :pid, comprobante_version = :ver,
                    comprobante_formato = :fmt, comprobante_fecha = NOW()
                WHERE id = :id AND comprobante_estado = 'PENDIENTE' AND comprobante_public_id IS NULL";
        if ($asesorId !== null) {
            $sql .= " AND asesor_id = :asesor";
        }
        $this->db->query($sql);
        $this->db->bind(':pid', $img['public_id']);
        $this->db->bind(':ver', $img['version']);
        $this->db->bind(':fmt', $img['formato']);
        $this->db->bind(':id', $id);
        if ($asesorId !== null) {
            $this->db->bind(':asesor', (int) $asesorId);
        }
        return $this->db->execute() && $this->db->rowCount() > 0;
    }

    // ---------------------------------------------------------
    // Captura: información operativa y seguimiento
    // ---------------------------------------------------------
    public function guardarOperativo($id, array $d)
    {
        // OJO: MySQL evalúa el SET de izquierda a derecha; movistar_actualizado va
        // primero para comparar contra los valores anteriores.
        $this->db->query("UPDATE solicitudes_pospago
                          SET movistar_actualizado = IF(
                                  NOT (estatus_actual <=> :eact2 AND estatus_pago <=> :epago2),
                                  NOW(), movistar_actualizado),
                              icc = :icc, numero_orden = :orden,
                              numero_asignado = :asignado,
                              estatus_actual = :eact,
                              estatus_pago = :epago
                          WHERE id = :id");
        $nul = function ($v) { return ($v === '' || $v === null) ? null : $v; };
        $this->db->bind(':icc', $nul($d['icc']));
        $this->db->bind(':orden', $nul($d['numero_orden']));
        $this->db->bind(':asignado', $nul($d['numero_asignado']));
        $this->db->bind(':eact', $nul($d['estatus_actual']));
        $this->db->bind(':epago', $nul($d['estatus_pago']));
        $this->db->bind(':eact2', $nul($d['estatus_actual']));
        $this->db->bind(':epago2', $nul($d['estatus_pago']));
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    /** REVISION -> REALIZADA (solo si sigue en revisión). */
    public function marcarRealizada($id, $usuarioNombre)
    {
        $this->db->query("UPDATE solicitudes_pospago
                          SET estado = 'REALIZADA', usuario_realizada = :u, fecha_realizada = NOW()
                          WHERE id = :id AND estado = 'REVISION'");
        $this->db->bind(':u', $usuarioNombre);
        $this->db->bind(':id', $id);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }

    // ---------------------------------------------------------
    // Rechazos
    // ---------------------------------------------------------
    /** Conteo por estado (para las pestañas de "Mis solicitudes"). */
    public function contarPorEstado($asesorId)
    {
        $this->db->query("SELECT estado, COUNT(*) AS n FROM solicitudes_pospago
                          WHERE asesor_id = :a GROUP BY estado");
        $this->db->bind(':a', (int) $asesorId);
        $r = ['REVISION' => 0, 'REALIZADA' => 0, 'RECHAZADA' => 0];
        foreach ($this->db->resultSet() as $f) {
            $r[$f['estado']] = (int) $f['n'];
        }
        return $r;
    }

    /** REVISION -> RECHAZADA (solo si sigue en revisión). */
    public function rechazar($id, $motivo, $comentario, $usuario)
    {
        $this->db->query("UPDATE solicitudes_pospago
                          SET estado = 'RECHAZADA', motivo_rechazo = :m, comentario_rechazo = :c,
                              usuario_rechazada = :u, fecha_rechazo = NOW()
                          WHERE id = :id AND estado = 'REVISION'");
        $this->db->bind(':m', $motivo);
        $this->db->bind(':c', $comentario);
        $this->db->bind(':u', $usuario);
        $this->db->bind(':id', $id);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }

    /**
     * El asesor corrige los datos del cliente y la solicitud vuelve a REVISION.
     * Solo aplica a rechazos por DATOS_PERSONALES_ERRONEOS y a solicitudes del propio asesor.
     */
    public function corregirYReprocesar($id, $asesorId, array $d)
    {
        $campos = ['nombre_completo', 'estado_nacimiento', 'fecha_nacimiento', 'curp', 'correo', 'telefono_contacto',
                   'ine_calle', 'ine_numero', 'ine_mz', 'ine_lt', 'ine_colonia',
                   'ine_municipio', 'ine_estado', 'ine_cp', 'ine_ocr'];
        $set = [];
        foreach ($campos as $c) {
            $set[] = "$c = :$c";
        }
        $this->db->query("UPDATE solicitudes_pospago
                          SET " . implode(', ', $set) . ",
                              estado = 'REVISION', fecha_reproceso = NOW()
                          WHERE id = :id AND asesor_id = :asesor
                            AND estado = 'RECHAZADA' AND motivo_rechazo = 'DATOS_PERSONALES_ERRONEOS'");
        foreach ($campos as $c) {
            $v = $d[$c] ?? null;
            $this->db->bind(':' . $c, ($v === '' ? null : $v));
        }
        $this->db->bind(':id', $id);
        $this->db->bind(':asesor', (int) $asesorId);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }

    // ---------------------------------------------------------
    // Carga de Movistar
    // ---------------------------------------------------------
    /** Solicitudes cuyo numero_asignado coincide con la línea (puede haber más de una). */
    public function getPorNumeroAsignado($linea)
    {
        $this->db->query("SELECT id, compania_original, nombre_completo, estatus_actual, estatus_pago, gestion_vinculacion, icc
                          FROM solicitudes_pospago WHERE numero_asignado = :n");
        $this->db->bind(':n', $linea);
        return $this->db->resultSet();
    }

    /**
     * Gestión de estatus: guarda el estatus actual y el estatus de pago (ver FiltroEstatus).
     * $estatusPago = null: no se toca el estatus de pago (BAIT solo maneja estatus actual).
     */
    public function actualizarMovistar($id, $estatusActual, $estatusPago)
    {
        $this->db->query("UPDATE solicitudes_pospago
                          SET estatus_actual = :ea,
                              " . ($estatusPago === null ? '' : 'estatus_pago = :ep,') . "
                              movistar_actualizado = NOW()
                          WHERE id = :id AND estado = 'REALIZADA'");   // solo se gestiona lo Realizado
        $this->db->bind(':ea', ($estatusActual === '' ? null : $estatusActual));
        if ($estatusPago !== null) {
            $this->db->bind(':ep', ($estatusPago === '' ? null : $estatusPago));
        }
        $this->db->bind(':id', $id);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }

    // ---------------------------------------------------------
    // Unicidad
    // ---------------------------------------------------------
    public function curpExiste($curp, $exceptoId = 0)
    {
        $this->db->query("SELECT id FROM solicitudes_pospago WHERE curp = :c AND id <> :id LIMIT 1");
        $this->db->bind(':c', $curp);
        $this->db->bind(':id', (int) $exceptoId);
        return $this->db->single() ?: false;
    }

    /** ¿Otra solicitud ya usa este ICC? */
    public function iccExiste($icc, $exceptoId = 0)
    {
        $this->db->query("SELECT id FROM solicitudes_pospago WHERE icc = :i AND id <> :id LIMIT 1");
        $this->db->bind(':i', $icc);
        $this->db->bind(':id', (int) $exceptoId);
        return $this->db->single() ?: false;
    }

    // ---------------------------------------------------------
    // Gestión de ICC: solo solicitudes con icc NULL
    // ---------------------------------------------------------
    private function filtroSinIcc($buscar)
    {
        $cond = ['icc IS NULL'];
        $params = [];
        $b = trim($buscar);
        if ($b !== '') {
            $cond[] = '(nombre_completo LIKE :q1 OR curp LIKE :q2 OR numero_asignado LIKE :q3 OR id = :idn)';
            $params[':q1'] = '%' . $b . '%';
            $params[':q2'] = '%' . $b . '%';
            $params[':q3'] = '%' . $b . '%';
            $params[':idn'] = (int) preg_replace('/\D/', '', $b);
        }
        return ['WHERE ' . implode(' AND ', $cond), $params];
    }

    public function getSinIcc($buscar, $limit, $offset)
    {
        list($where, $params) = $this->filtroSinIcc($buscar);
        $this->db->query("SELECT id, compania_original, fecha_creacion, nombre_completo, asesor_nombre, tipo_sim, estado,
                                 tipo_tramite, plan_nombre, numero_asignado
                          FROM solicitudes_pospago $where
                          ORDER BY id ASC
                          LIMIT " . (int) $limit . " OFFSET " . (int) $offset);
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        return $this->db->resultSet();
    }

    public function contarSinIcc($buscar)
    {
        list($where, $params) = $this->filtroSinIcc($buscar);
        $this->db->query("SELECT COUNT(*) AS total FROM solicitudes_pospago $where");
        foreach ($params as $k => $v) {
            $this->db->bind($k, $v);
        }
        $r = $this->db->single();
        return (int) ($r['total'] ?? 0);
    }

    /** Solo asigna si sigue sin ICC (no pisa uno ya capturado). */
    public function guardarIccSiVacio($id, $icc)
    {
        $this->db->query("UPDATE solicitudes_pospago SET icc = :i WHERE id = :id AND icc IS NULL");
        $this->db->bind(':i', $icc);
        $this->db->bind(':id', (int) $id);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }

    // ---------------------------------------------------------
    // Vinculación (carga por archivo)
    // ---------------------------------------------------------
    public function actualizarVinculacion($id, $valor, $usuarioId, $usuarioNombre, $archivo)
    {
        $this->db->query("UPDATE solicitudes_pospago
                          SET gestion_vinculacion = :v, gestion_usuario_vinculacion = :u, gestion_fecha_vinculacion = NOW()
                          WHERE id = :id AND estado = 'REALIZADA'
                            AND " . FiltroEstatus::SQL);
        // solo se gestiona lo Realizado que ya pasó el filtro de Movistar
        $this->db->bind(':v', $valor);
        $this->db->bind(':u', $usuarioNombre);
        $this->db->bind(':id', (int) $id);
        if (!$this->db->execute() || $this->db->rowCount() < 1) {
            return false;
        }
        try {   // el historial es complementario
            $this->db->query("INSERT INTO gestion_vinculacion_log (solicitud_id, gestion_vinculacion, usuario_id, usuario_nombre, archivo)
                              VALUES (:id, :v, :uid, :u, :a)");
            $this->db->bind(':id', (int) $id);
            $this->db->bind(':v', $valor);
            $this->db->bind(':uid', $usuarioId ? (int) $usuarioId : null);
            $this->db->bind(':u', $usuarioNombre);
            $this->db->bind(':a', $archivo);
            $this->db->execute();
        } catch (Exception $e) {
            error_log('gestion_vinculacion_log: ' . $e->getMessage());
        }
        return true;
    }

    // ---------------------------------------------------------
    // Trámites exitosos y dashboard
    //   Exitoso = Realizada + SNS MOVISTAR + llamada ACTIVA CONTESTO / ACTIVA NO CONTESTO
    // ---------------------------------------------------------
    const SQL_EXITOSA = "estado = 'REALIZADA'
                         AND compania_telefonica_sns = 'MOVISTAR'
                         AND gestion_llamada IN ('ACTIVA_CONTESTO','ACTIVA_NO_CONTESTO')";

    private function filtroExitosas($asesorId, $desde, $hasta, $buscar)
    {
        $cond = [self::SQL_EXITOSA, 'asesor_id = :asesor'];
        $params = [':asesor' => (int) $asesorId];
        if ($desde !== '') { $cond[] = 'DATE(fecha_realizada) >= :desde'; $params[':desde'] = $desde; }
        if ($hasta !== '') { $cond[] = 'DATE(fecha_realizada) <= :hasta'; $params[':hasta'] = $hasta; }
        $b = trim($buscar);
        if ($b !== '') {
            $cond[] = '(nombre_completo LIKE :q1 OR numero_asignado LIKE :q2 OR id = :idn)';
            $params[':q1'] = '%' . $b . '%';
            $params[':q2'] = '%' . $b . '%';
            $params[':idn'] = (int) preg_replace('/\D/', '', $b);
        }
        return ['WHERE ' . implode(' AND ', $cond), $params];
    }

    public function getExitosas($asesorId, $desde, $hasta, $buscar, $limit, $offset)
    {
        list($where, $params) = $this->filtroExitosas($asesorId, $desde, $hasta, $buscar);
        $this->db->query("SELECT id, compania_original, nombre_completo, plan_nombre, plan_comision, numero_asignado,
                                 fecha_realizada, gestion_llamada
                          FROM solicitudes_pospago $where
                          ORDER BY fecha_realizada DESC, id DESC
                          LIMIT " . (int) $limit . " OFFSET " . (int) $offset);
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        return $this->db->resultSet();
    }

    public function contarExitosas($asesorId, $desde, $hasta, $buscar)
    {
        list($where, $params) = $this->filtroExitosas($asesorId, $desde, $hasta, $buscar);
        $this->db->query("SELECT COUNT(*) AS total FROM solicitudes_pospago $where");
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        $r = $this->db->single();
        return (int) ($r['total'] ?? 0);
    }

    /** Trámites realizados por vendedor (por fecha_realizada), con cuántos son exitosos. */
    public function resumenPorVendedor($desde, $hasta)
    {
        $cond = ["estado = 'REALIZADA'"];
        $params = [];
        if ($desde !== '') { $cond[] = 'DATE(fecha_realizada) >= :desde'; $params[':desde'] = $desde; }
        if ($hasta !== '') { $cond[] = 'DATE(fecha_realizada) <= :hasta'; $params[':hasta'] = $hasta; }
        $this->db->query("SELECT asesor_id, asesor_nombre,
                                 COUNT(*) AS realizados,
                                 SUM(CASE WHEN compania_telefonica_sns = 'MOVISTAR'
                                           AND gestion_llamada IN ('ACTIVA_CONTESTO','ACTIVA_NO_CONTESTO')
                                          THEN 1 ELSE 0 END) AS exitosos
                          FROM solicitudes_pospago
                          WHERE " . implode(' AND ', $cond) . "
                          GROUP BY asesor_id, asesor_nombre
                          ORDER BY realizados DESC, asesor_nombre ASC");
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        return $this->db->resultSet();
    }

    // ---------------------------------------------------------
    // Envío a control_sim (otra base)
    // ---------------------------------------------------------
    /** Reserva el envío: true solo para quien logra marcarla (evita duplicados). */
    public function reclamarControlSim($id)
    {
        $this->db->query("UPDATE solicitudes_pospago SET control_sim_enviado = NOW()
                          WHERE id = :id AND control_sim_enviado IS NULL");
        $this->db->bind(':id', (int) $id);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }

    /** Si el envío falló, se libera para poder reintentarlo. */
    public function liberarControlSim($id)
    {
        $this->db->query("UPDATE solicitudes_pospago SET control_sim_enviado = NULL WHERE id = :id");
        $this->db->bind(':id', (int) $id);
        return $this->db->execute();
    }

    // ---------------------------------------------------------
    // Seguimiento del primer pago (recordatorio por WhatsApp)
    //   Aplica a solicitudes REALIZADAS con número asignado cuando
    //   ya pasaron DIAS_SEGUIMIENTO días desde fecha_creacion.
    // ---------------------------------------------------------
    const DIAS_SEGUIMIENTO = 20;

    /** Condición SQL común: la solicitud ya requiere seguimiento. */
    private function condSeguimiento()
    {
        return "estado = 'REALIZADA'
                AND numero_asignado IS NOT NULL AND numero_asignado <> ''
                AND fecha_creacion <= DATE_SUB(CURDATE(), INTERVAL " . (int) self::DIAS_SEGUIMIENTO . " DAY)";
    }

    /** Solicitudes del asesor cuyo aviso aún no confirma (para el modal obligatorio). */
    public function seguimientoPorEnterar($asesorId)
    {
        $this->db->query("SELECT id, compania_original, nombre_completo, fecha_creacion, numero_asignado
                          FROM solicitudes_pospago
                          WHERE asesor_id = :a AND " . $this->condSeguimiento() . "
                            AND fecha_confirmacion_seguimiento IS NULL AND seguimiento_public_id IS NULL
                          ORDER BY fecha_creacion ASC, id ASC");
        $this->db->bind(':a', (int) $asesorId);
        return $this->db->resultSet();
    }

    /** El vendedor confirma ("Enterado") los avisos indicados. Devuelve cuántos marcó. */
    public function marcarSeguimientoEnterado($asesorId, array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return 0;
        }
        $marcas = [];
        foreach ($ids as $i => $id) {
            $marcas[] = ':id' . $i;
        }
        $this->db->query("UPDATE solicitudes_pospago SET fecha_confirmacion_seguimiento = NOW()
                          WHERE asesor_id = :a AND id IN (" . implode(',', $marcas) . ")
                            AND fecha_confirmacion_seguimiento IS NULL AND " . $this->condSeguimiento());
        $this->db->bind(':a', (int) $asesorId);
        foreach ($ids as $i => $id) {
            $this->db->bind(':id' . $i, $id);
        }
        $this->db->execute();
        return $this->db->rowCount();
    }

    /**
     * WHERE + parámetros del listado de seguimiento.
     *   $asesorId     : id del vendedor, o null/0 para TODOS (vista del ADMIN)
     *   $tab          : pendientes | completados
     *   $confirmacion : solo en pendientes: '' (todas) | sin_confirmar | confirmado
     */
    private function filtroSeguimiento($asesorId, $tab, $buscar, $confirmacion = '')
    {
        $cond   = [$this->condSeguimiento()];
        $params = [];
        if ((int) $asesorId > 0) {
            $cond[] = 'asesor_id = :a';
            $params[':a'] = (int) $asesorId;
        }
        $cond[] = $tab === 'completados' ? 'seguimiento_public_id IS NOT NULL' : 'seguimiento_public_id IS NULL';
        if ($tab !== 'completados' && $confirmacion === 'sin_confirmar') {
            $cond[] = 'fecha_confirmacion_seguimiento IS NULL';
        } elseif ($tab !== 'completados' && $confirmacion === 'confirmado') {
            $cond[] = 'fecha_confirmacion_seguimiento IS NOT NULL';
        }

        $buscar = trim((string) $buscar);
        if ($buscar !== '') {
            $digitos = preg_replace('/\D/', '', $buscar);
            $cond[] = '(nombre_completo LIKE :q1 OR numero_asignado LIKE :q2 OR asesor_nombre LIKE :q3 OR id = :idn)';
            $params[':q1']  = '%' . $buscar . '%';
            $params[':q2']  = '%' . ($digitos !== '' ? $digitos : $buscar) . '%';
            $params[':q3']  = '%' . $buscar . '%';
            $params[':idn'] = (int) $digitos;
        }
        return ['WHERE ' . implode(' AND ', $cond), $params];
    }

    public function contarSeguimiento($asesorId, $tab, $buscar = '', $confirmacion = '')
    {
        list($where, $params) = $this->filtroSeguimiento($asesorId, $tab, $buscar, $confirmacion);
        $this->db->query("SELECT COUNT(*) AS total FROM solicitudes_pospago $where");
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        $fila = $this->db->single();
        return (int) ($fila['total'] ?? 0);
    }

    public function getSeguimiento($asesorId, $tab, $buscar, $limit, $offset, $confirmacion = '')
    {
        list($where, $params) = $this->filtroSeguimiento($asesorId, $tab, $buscar, $confirmacion);
        $this->db->query("SELECT id, compania_original, nombre_completo, fecha_creacion, numero_asignado, plan_nombre,
                                 asesor_nombre, fecha_confirmacion_seguimiento, seguimiento_fecha,
                                 DATEDIFF(CURDATE(), fecha_creacion) AS dias
                          FROM solicitudes_pospago $where
                          ORDER BY " . ($tab === 'completados' ? 'seguimiento_fecha DESC' : 'fecha_creacion ASC, id ASC') . "
                          LIMIT " . (int) $limit . " OFFSET " . (int) $offset);
        foreach ($params as $k => $v) { $this->db->bind($k, $v); }
        return $this->db->resultSet();
    }

    /**
     * Guarda la captura de WhatsApp. Solo una vez, solo si la solicitud ya requiere
     * seguimiento y pertenece al asesor. Si no había confirmado el aviso, lo confirma.
     */
    public function guardarSeguimiento($id, array $img, $asesorId)
    {
        $this->db->query("UPDATE solicitudes_pospago
                          SET seguimiento_public_id = :pid, seguimiento_version = :ver,
                              seguimiento_formato = :fmt, seguimiento_fecha = NOW(),
                              fecha_confirmacion_seguimiento = COALESCE(fecha_confirmacion_seguimiento, NOW())
                          WHERE id = :id AND asesor_id = :a AND seguimiento_public_id IS NULL
                            AND " . $this->condSeguimiento());
        $this->db->bind(':pid', $img['public_id']);
        $this->db->bind(':ver', $img['version']);
        $this->db->bind(':fmt', $img['formato']);
        $this->db->bind(':id', (int) $id);
        $this->db->bind(':a', (int) $asesorId);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }
}
