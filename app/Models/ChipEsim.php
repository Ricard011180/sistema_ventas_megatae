<?php
/**
 * Modelo ChipEsim
 * Corresponde a la tabla chip_esim.
 * tipo_sim ('ESIM' | 'FISICA') viene del CSV de carga de stock.
 * fecha_carga_stock la asigna un TRIGGER en la BD (siempre CURDATE()).
 * fecha_registro_venta la asigna otro TRIGGER cuando estatus pasa de
 * DISPONIBLE a PENDIENTE.
 * estatus nace en 'DISPONIBLE' por el DEFAULT de la columna.
 * tipo_venta ('PUBLICIDAD' | 'ORGANICO') lo elige el vendedor al sacar
 * la venta (ver registrarVenta()).
 *
 * Validación de pago: validado_pago, fecha_validacion_pago y
 * validado_usuario (ver marcarValidacionPago()).
 */
class ChipEsim
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    // Listado para la tabla del panel de Stock > eSIM
    public function getAll()
    {
        $sql = "SELECT id, icc, dn, compania, tipo_sim, producto, precio, recarga, comision,
                       fecha_carga_stock, asesor, estatus
                FROM chip_esim
                ORDER BY id DESC
                LIMIT 10";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    // Stock paginado (10 en 10) con búsqueda opcional por ICC o DN
    public function paginarStock($limite, $offset, $q = '')
    {
        $sql = "SELECT id, icc, dn, compania, tipo_sim, producto, precio, recarga, comision,
                       fecha_carga_stock, asesor, estatus
                FROM chip_esim"
             . ($q !== '' ? " WHERE (icc LIKE :q1 OR dn LIKE :q2)" : "")
             . " ORDER BY id DESC LIMIT :limite OFFSET :offset";
        $this->db->query($sql);
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $this->db->bind(':q1', $like);
            $this->db->bind(':q2', $like);
        }
        $this->db->bind(':limite', (int) $limite);
        $this->db->bind(':offset', (int) $offset);
        return $this->db->resultSet();
    }

    public function contarStock($q = '')
    {
        $this->db->query("SELECT COUNT(*) AS total FROM chip_esim"
            . ($q !== '' ? " WHERE (icc LIKE :q1 OR dn LIKE :q2)" : ""));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $this->db->bind(':q1', $like);
            $this->db->bind(':q2', $like);
        }
        $f = $this->db->single();
        return (int) ($f['total'] ?? 0);
    }

    // Compañías ya usadas en el stock (para sugerirlas al agregar una SIM)
    public function getCompanias()
    {
        $this->db->query("SELECT DISTINCT compania FROM chip_esim WHERE compania IS NOT NULL AND compania <> '' ORDER BY compania");
        return array_column($this->db->resultSet(), 'compania');
    }

    // Evita cargar dos veces el mismo ICC (es UNIQUE en la tabla)
    public function iccExiste($icc)
    {
        $this->db->query('SELECT id FROM chip_esim WHERE icc = :icc');
        $this->db->bind(':icc', $icc);
        $this->db->single();
        return $this->db->rowCount() > 0;
    }

    // Inserta un chip proveniente de una fila del CSV.
    // producto/precio/recarga/comision ya vienen resueltos desde el
    // catálogo de producto (buscados por producto + precio + comisión).
    // asesor es opcional: si viene null el chip entra a la BOLSA GENERAL.
    // (no se manda fecha_carga_stock ni estatus: los pone la BD sola)
    public function create($data)
    {
        $sql = "INSERT INTO chip_esim (icc, dn, compania, tipo_sim, producto, precio, recarga, comision, asesor)
                VALUES (:icc, :dn, :compania, :tipo_sim, :producto, :precio, :recarga, :comision, :asesor)";

        $this->db->query($sql);
        $this->db->bind(':icc', $data['icc']);
        $this->db->bind(':dn', $data['dn']);
        $this->db->bind(':compania', $data['compania']);
        $this->db->bind(':tipo_sim', $data['tipo_sim']);
        $this->db->bind(':producto', $data['producto']);
        $this->db->bind(':precio', $data['precio']);
        $this->db->bind(':recarga', $data['recarga']);
        $this->db->bind(':comision', $data['comision']);
        $this->db->bind(':asesor', $data['asesor'] ?? null);

        return $this->db->execute();
    }

    // Chips asignados a un vendedor (por nombre completo) filtrados por
    // estatus. Incluye tipo_venta y precio/recarga/comision porque ya
    // vienen asignados desde Activación (no se vuelven a pedir al
    // vendedor al hacer la venta, salvo tipo_venta que él sí elige).
    // Usado en el panel Ventas > eSIM (pestañas Pendiente/Exitoso/Rechazado)
    // y en el Dashboard del vendedor.
    // $limit/$offset opcionales: si $limit es null, trae todo (sin paginar).
    public function getByAsesorYEstatus($asesor, $estatus, $limit = null, $offset = 0)
    {
        $sql = "SELECT id, icc, dn, compania, tipo_sim, producto, precio, recarga, comision, tipo_venta,
                       fecha_carga_stock, asesor, fecha_registro_venta, estatus, comentario_rechazo
                FROM chip_esim
                WHERE asesor = :asesor AND " . $this->condicionEstatusVendedor($estatus) . "
                ORDER BY id DESC";

        if ($limit !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $this->db->query($sql);
        $this->db->bind(':asesor', $asesor);
        if ($estatus !== 'PENDIENTE') {
            $this->db->bind(':estatus', $estatus);
        }
        if ($limit !== null) {
            $this->db->bind(':limit', (int) $limit);
            $this->db->bind(':offset', (int) $offset);
        }
        return $this->db->resultSet();
    }

    // Para el vendedor, "Pendientes" incluye las ventas que aún están
    // POR_VALIDAR (comprobante en revisión) y las ya validadas (PENDIENTE).
    private function condicionEstatusVendedor($estatus)
    {
        return $estatus === 'PENDIENTE'
            ? "estatus IN ('POR_VALIDAR', 'PENDIENTE')"
            : 'estatus = :estatus';
    }

    // Cuenta cuántos chips tiene un vendedor en un estatus (para la
    // paginación de la pestaña correspondiente en Ventas > eSIM).
    public function countByAsesorYEstatus($asesor, $estatus)
    {
        $this->db->query('SELECT COUNT(*) AS total FROM chip_esim WHERE asesor = :asesor AND ' . $this->condicionEstatusVendedor($estatus));
        $this->db->bind(':asesor', $asesor);
        if ($estatus !== 'PENDIENTE') {
            $this->db->bind(':estatus', $estatus);
        }
        $fila = $this->db->single();
        return (int) $fila['total'];
    }

    // Buscador del vendedor: sus ventas (cualquier estatus salvo DISPONIBLE) cuyo ICC o DN
    // contengan el texto. Sirve para saber en qué estatus quedó una venta.
    public function buscarPorAsesor($asesor, $texto, $limite = 30)
    {
        $this->db->query("SELECT id, icc, dn, compania, tipo_sim, producto, tipo_venta,
                                 fecha_registro_venta, estatus, comentario_rechazo
                          FROM chip_esim
                          WHERE asesor = :asesor
                            AND estatus <> 'DISPONIBLE'
                            AND (icc LIKE :q1 OR dn LIKE :q2)
                          ORDER BY fecha_registro_venta DESC, id DESC
                          LIMIT :limite");
        $like = '%' . addcslashes($texto, '%_\\') . '%';
        $this->db->bind(':asesor', $asesor);
        $this->db->bind(':q1', $like);
        $this->db->bind(':q2', $like);
        $this->db->bind(':limite', (int) $limite);
        return $this->db->resultSet();
    }

    // Buscador del vendedor sobre TODA la tabla: devuelve sus ventas, el stock disponible
    // y los chips de otros asesores (el controlador decide qué datos mostrar de cada uno).
    public function buscarEnBase($asesor, $texto, $limite = 30)
    {
        $this->db->query("SELECT id, icc, dn, compania, tipo_sim, producto, tipo_venta,
                                 fecha_registro_venta, estatus, comentario_rechazo, asesor
                          FROM chip_esim
                          WHERE (icc LIKE :q1 OR dn LIKE :q2)
                          ORDER BY (asesor = :asesor AND estatus <> 'DISPONIBLE') DESC,
                                   fecha_registro_venta DESC, id DESC
                          LIMIT :limite");
        $like = '%' . addcslashes($texto, '%_\\') . '%';
        $this->db->bind(':asesor', $asesor);
        $this->db->bind(':q1', $like);
        $this->db->bind(':q2', $like);
        $this->db->bind(':limite', (int) $limite);
        return $this->db->resultSet();
    }

    // Un chip puntual por id (para validar en el servidor si ya trae DN).
    public function getById($id)
    {
        $this->db->query('SELECT id, icc, dn, asesor, estatus FROM chip_esim WHERE id = :id');
        $this->db->bind(':id', $id);
        return $this->db->single();
    }


    // La venta nace directamente en PENDIENTE (ya no hay validación de comprobante por
    // MEGATAE): el comprobante queda guardado y se consulta desde Revisión > Pendientes.
    // asesor_antes y dn_antes guardan cómo estaba el chip, para devolverlo igual si luego
    // se libera la SIM desde Pendientes. (En un UPDATE de MySQL las asignaciones se evalúan
    // de izquierda a derecha: por eso van primero.)
    // $pago: metodo, cuenta_id, cuenta_texto, referencia, comprobante_public_id/version/formato
    public function registrarVenta($id, $asesor, $dn, $tipoVenta, array $pago)
    {
        $sql = "UPDATE chip_esim
                SET asesor_antes = asesor,
                    dn_antes = dn,
                    dn = IF(dn IS NULL OR dn = '', :dn, dn),
                    asesor = :asesor,
                    tipo_venta = :tipo_venta,
                    pago_metodo = :pago_metodo,
                    pago_cuenta_id = :pago_cuenta_id,
                    pago_cuenta_texto = :pago_cuenta_texto,
                    pago_referencia = :pago_referencia,
                    pago_comprobante_public_id = :pago_pid,
                    pago_comprobante_version = :pago_ver,
                    pago_comprobante_formato = :pago_fmt,
                    fecha_registro_venta = NOW(),
                    estatus = 'PENDIENTE'
                WHERE id = :id
                  AND estatus = 'DISPONIBLE'
                  AND (asesor IS NULL OR asesor = '' OR asesor = :asesor_chk)";

        $this->db->query($sql);
        $this->db->bind(':dn', $dn);
        $this->db->bind(':asesor', $asesor);
        $this->db->bind(':tipo_venta', $tipoVenta);
        $this->db->bind(':pago_metodo', $pago['metodo']);
        $this->db->bind(':pago_cuenta_id', $pago['cuenta_id']);
        $this->db->bind(':pago_cuenta_texto', $pago['cuenta_texto']);
        $this->db->bind(':pago_referencia', $pago['referencia']);
        $this->db->bind(':pago_pid', $pago['comprobante_public_id']);
        $this->db->bind(':pago_ver', $pago['comprobante_version']);
        $this->db->bind(':pago_fmt', $pago['comprobante_formato']);
        $this->db->bind(':id', $id);
        $this->db->bind(':asesor_chk', $asesor);

        $this->db->execute();
        return $this->db->rowCount() > 0;
    }

    // Chips DISPONIBLES que un vendedor puede ver/tomar: los que tiene
    // asignados a su nombre + la bolsa general (asesor NULL o vacío).
    // Los asignados a OTRO asesor no aparecen. Sus propios chips salen
    // primero. $limit/$offset opcionales (null = sin paginar).
    public function getDisponiblesParaAsesor($asesor, $limit = null, $offset = 0)
    {
        $sql = "SELECT id, icc, dn, compania, tipo_sim, producto, precio, recarga, comision, tipo_venta,
                       fecha_carga_stock, asesor, fecha_registro_venta, estatus,
                       comentario_rechazo, validado_pago
                FROM chip_esim
                WHERE estatus = 'DISPONIBLE'
                  AND (asesor IS NULL OR asesor = '' OR asesor = :asesor)
                ORDER BY (asesor IS NULL OR asesor = '') ASC, id DESC";

        if ($limit !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $this->db->query($sql);
        $this->db->bind(':asesor', $asesor);
        if ($limit !== null) {
            $this->db->bind(':limit', (int) $limit);
            $this->db->bind(':offset', (int) $offset);
        }
        return $this->db->resultSet();
    }

    public function countDisponiblesParaAsesor($asesor)
    {
        $this->db->query("SELECT COUNT(*) AS total
                          FROM chip_esim
                          WHERE estatus = 'DISPONIBLE'
                            AND (asesor IS NULL OR asesor = '' OR asesor = :asesor)");
        $this->db->bind(':asesor', $asesor);
        $fila = $this->db->single();
        return (int) $fila['total'];
    }

    // Todos los chips de un estatus (sin filtrar por asesor).
    // Usado por CAPTURA/ADMIN para revisar las ventas de todos los
    // vendedores (RevisionController), y como bolsa general disponible
    // en Ventas.
    // $limit/$offset opcionales: si $limit es null, trae todo (sin paginar).
    public function getByEstatus($estatus, $limit = null, $offset = 0, $q = '')
    {
        $sql = "SELECT id, icc, dn, compania, tipo_sim, producto, precio, recarga, comision, tipo_venta,
                       fecha_carga_stock, asesor, fecha_registro_venta, estatus,
                       comentario_rechazo, validado_pago, fecha_validacion_pago, validado_usuario,
                       pago_metodo, pago_cuenta_id, pago_cuenta_texto, pago_referencia,
                       (pago_comprobante_public_id IS NOT NULL) AS tiene_comprobante,
                       gestion_vinculacion, gestion_fecha_vinculacion, gestion_usuario_vinculacion
                FROM chip_esim
                WHERE estatus = :estatus"
             . ($q !== '' ? " AND (icc LIKE :q1 OR dn LIKE :q2)" : "")
             . " ORDER BY fecha_registro_venta DESC, id DESC";
        if ($limit !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $this->db->query($sql);
        $this->db->bind(':estatus', $estatus);
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $this->db->bind(':q1', $like);
            $this->db->bind(':q2', $like);
        }
        if ($limit !== null) {
            $this->db->bind(':limit', (int) $limit);
            $this->db->bind(':offset', (int) $offset);
        }
        return $this->db->resultSet();
    }

    // Cuenta cuántos chips hay en un estatus (para la paginación de la
    // pestaña "Disponibles" en Ventas > eSIM).
    // ---------------------------------------------------------
    // Vinculación (Revisión -> Pendientes): solo SIM de MOVISTAR.
    // Se consulta en la API de distribuidores; el resultado es informativo.
    // ---------------------------------------------------------
    const COND_VINCULACION = "estatus = 'PENDIENTE' AND UPPER(compania) LIKE '%MOVISTAR%' AND dn IS NOT NULL AND dn <> ''";

    /** Ids de las SIM Movistar pendientes por consultar (sin resultado o NO VINCULADO). */
    public function porConsultarVinculacion()
    {
        $this->db->query("SELECT id FROM chip_esim
                          WHERE " . self::COND_VINCULACION . "
                            AND (gestion_vinculacion IS NULL OR gestion_vinculacion = 'NO VINCULADO')
                          ORDER BY fecha_registro_venta ASC, id ASC");
        return array_map(function ($r) { return (int) $r['id']; }, $this->db->resultSet());
    }

    /** Una SIM Movistar pendiente (o null). */
    public function elegibleVinculacion($id)
    {
        $this->db->query("SELECT id, icc, dn, gestion_vinculacion FROM chip_esim
                          WHERE id = :id AND " . self::COND_VINCULACION);
        $this->db->bind(':id', (int) $id);
        $r = $this->db->single();
        return $r ?: null;
    }

    /** Guarda el resultado de la consulta (VINCULADO / NO VINCULADO), quién y cuándo. */
    public function guardarVinculacion($id, $valor, $usuario)
    {
        $this->db->query("UPDATE chip_esim
                          SET gestion_vinculacion = :v, gestion_usuario_vinculacion = :u, gestion_fecha_vinculacion = NOW()
                          WHERE id = :id AND " . self::COND_VINCULACION);
        $this->db->bind(':v', $valor);
        $this->db->bind(':u', $usuario);
        $this->db->bind(':id', (int) $id);
        return $this->db->execute() && $this->db->rowCount() > 0;
    }
    public function countByEstatus($estatus, $q = '')
    {
        $this->db->query('SELECT COUNT(*) AS total FROM chip_esim WHERE estatus = :estatus'
            . ($q !== '' ? ' AND (icc LIKE :q1 OR dn LIKE :q2)' : ''));
        $this->db->bind(':estatus', $estatus);
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $this->db->bind(':q1', $like);
            $this->db->bind(':q2', $like);
        }
        $fila = $this->db->single();
        return (int) $fila['total'];
    }

    // Aprueba la venta: PENDIENTE -> EXITOSO, o RECHAZADO -> EXITOSO
    // (por si se soluciona el motivo del rechazo y se decide completarla).
    // La condición "estatus IN ('PENDIENTE','RECHAZADO')" garantiza que
    // esta acción solo pueda aplicarse una vez por chip.
    public function marcarExitoso($id)
    {
        $sql = "UPDATE chip_esim
                SET estatus = 'EXITOSO'
                WHERE id = :id
                  AND estatus IN ('PENDIENTE', 'RECHAZADO')";

        $this->db->query($sql);
        $this->db->bind(':id', $id);
        $this->db->execute();

        return $this->db->rowCount() > 0;
    }

    // El CAPTURA/ADMIN rechaza la venta: PENDIENTE -> RECHAZADO, guardando
    // el motivo. Igual que marcarExitoso(), el "AND estatus = 'PENDIENTE'"
    // asegura que esta acción solo pueda aplicarse una vez.
    public function marcarRechazado($id, $comentario)
    {
        $sql = "UPDATE chip_esim
                SET estatus = 'RECHAZADO',
                    comentario_rechazo = :comentario
                WHERE id = :id
                  AND estatus = 'PENDIENTE'";

        $this->db->query($sql);
        $this->db->bind(':comentario', $comentario);
        $this->db->bind(':id', $id);
        $this->db->execute();

        return $this->db->rowCount() > 0;
    }

    // Ventas que quedaron en POR_VALIDAR de la etapa anterior pasan a PENDIENTE
    // (se conserva su fecha de venta). Es idempotente.
    public function pasarPorValidarAPendiente()
    {
        $this->db->query("UPDATE chip_esim SET estatus = 'PENDIENTE' WHERE estatus = 'POR_VALIDAR'");
        $this->db->execute();
        return $this->db->rowCount();
    }

    // (En desuso) MEGATAE valida el comprobante: POR_VALIDAR -> PENDIENTE, dejando quién
    // validó (validacion_megatae) y cuándo (fecha_validacion_megatae).
    // El "AND estatus = 'POR_VALIDAR'" hace que solo pueda aplicarse una vez.
    public function validarPago($id, $usuarioId, $usuarioNombre)
    {
        $snap = $this->getParaValidacion($id);
        if (!$snap) {
            return false;
        }

        $this->db->query("UPDATE chip_esim
                          SET estatus = 'PENDIENTE',
                              validacion_megatae = :usuario,
                              fecha_validacion_megatae = NOW()
                          WHERE id = :id AND estatus = 'POR_VALIDAR'");
        $this->db->bind(':usuario', $usuarioNombre);
        $this->db->bind(':id', $id);
        $this->db->execute();

        if ($this->db->rowCount() < 1) {
            return false;
        }
        $this->registrarLogValidacion($snap, 'VALIDADO', $usuarioId, $usuarioNombre, null);
        return true;
    }

    // MEGATAE rechaza el comprobante: la ICC vuelve a DISPONIBLE, con el
    // asesor y el DN que tenía ANTES de la venta (asesor_antes / dn_antes).
    // Una copia de la venta rechazada queda en validacion_pago_log.
    public function rechazarPago($id, $usuarioId, $usuarioNombre, $motivo)
    {
        $snap = $this->getParaValidacion($id);
        if (!$snap) {
            return false;
        }

        $this->db->query("UPDATE chip_esim
                          SET estatus = 'DISPONIBLE',
                              asesor = asesor_antes,
                              dn = dn_antes,
                              asesor_antes = NULL,
                              dn_antes = NULL,
                              tipo_venta = NULL,
                              fecha_registro_venta = NULL,
                              pago_metodo = NULL,
                              pago_cuenta_id = NULL,
                              pago_cuenta_texto = NULL,
                              pago_referencia = NULL,
                              pago_comprobante_public_id = NULL,
                              pago_comprobante_version = NULL,
                              pago_comprobante_formato = NULL,
                              validacion_megatae = NULL,
                              fecha_validacion_megatae = NULL
                          WHERE id = :id AND estatus = 'POR_VALIDAR'");
        $this->db->bind(':id', $id);
        $this->db->execute();

        if ($this->db->rowCount() < 1) {
            return false;
        }
        $this->registrarLogValidacion($snap, 'RECHAZADO', $usuarioId, $usuarioNombre, $motivo);
        return true;
    }

    // MEGATAE corrige el método de pago y la referencia mientras la venta
    // sigue POR_VALIDAR. EFECTIVO no lleva cuenta (se limpia). Devuelve true
    // si hubo cambios.
    public function editarPago($id, $metodo, $cuentaId, $cuentaTexto, $referencia)
    {
        $this->db->query("UPDATE chip_esim
                          SET pago_metodo = :metodo,
                              pago_cuenta_id = :cuenta_id,
                              pago_cuenta_texto = :cuenta_texto,
                              pago_referencia = :ref
                          WHERE id = :id AND estatus = 'POR_VALIDAR'");
        $this->db->bind(':metodo', $metodo);
        $this->db->bind(':cuenta_id', $cuentaId);
        $this->db->bind(':cuenta_texto', $cuentaTexto);
        $this->db->bind(':ref', ($referencia === '' ? null : $referencia));
        $this->db->bind(':id', $id);
        $this->db->execute();
        return $this->db->rowCount() > 0;
    }

    // Desde PENDIENTES: la SIM se libera (motivo "DISPONIBLE") y vuelve a
    // estar DISPONIBLE para una nueva venta, igual que al rechazar un
    // comprobante (asesor/DN como estaban antes de la venta).
    public function liberarDesdePendiente($id, $usuarioId, $usuarioNombre)
    {
        $snap = $this->getParaValidacion($id, 'PENDIENTE');
        if (!$snap) {
            return false;
        }

        $this->db->query("UPDATE chip_esim
                          SET estatus = 'DISPONIBLE',
                              asesor = asesor_antes,
                              dn = dn_antes,
                              asesor_antes = NULL,
                              dn_antes = NULL,
                              tipo_venta = NULL,
                              fecha_registro_venta = NULL,
                              comentario_rechazo = NULL,
                              validado_pago = NULL,
                              fecha_validacion_pago = NULL,
                              validado_usuario = NULL,
                              pago_metodo = NULL,
                              pago_cuenta_id = NULL,
                              pago_cuenta_texto = NULL,
                              pago_referencia = NULL,
                              pago_comprobante_public_id = NULL,
                              pago_comprobante_version = NULL,
                              pago_comprobante_formato = NULL,
                              validacion_megatae = NULL,
                              fecha_validacion_megatae = NULL
                          WHERE id = :id AND estatus = 'PENDIENTE'");
        $this->db->bind(':id', $id);
        $this->db->execute();

        if ($this->db->rowCount() < 1) {
            return false;
        }
        try {
            $this->registrarLogValidacion($snap, 'RECHAZADO', $usuarioId, $usuarioNombre, 'DISPONIBLE (liberada desde Pendientes)');
        } catch (Exception $e) { /* el historial no debe frenar la liberación */ }
        return true;
    }

    // Foto de la venta POR_VALIDAR (para el historial)
    private function getParaValidacion($id, $estatus = 'POR_VALIDAR')
    {
        $this->db->query("SELECT id, icc, asesor, dn, pago_metodo, pago_cuenta_texto, pago_referencia,
                                 pago_comprobante_public_id, pago_comprobante_version, pago_comprobante_formato
                          FROM chip_esim
                          WHERE id = :id AND estatus = :estatus");
        $this->db->bind(':id', $id);
        $this->db->bind(':estatus', $estatus);
        return $this->db->single();
    }

    private function registrarLogValidacion(array $s, $accion, $usuarioId, $usuarioNombre, $motivo)
    {
        $this->db->query("INSERT INTO validacion_pago_log
                (chip_id, icc, accion, usuario_id, usuario_nombre, motivo, asesor, dn,
                 pago_metodo, pago_cuenta_texto, pago_referencia,
                 comprobante_public_id, comprobante_version, comprobante_formato)
              VALUES
                (:chip_id, :icc, :accion, :uid, :unombre, :motivo, :asesor, :dn,
                 :metodo, :cuenta, :ref, :pid, :ver, :fmt)");
        $this->db->bind(':chip_id', $s['id']);
        $this->db->bind(':icc', $s['icc']);
        $this->db->bind(':accion', $accion);
        $this->db->bind(':uid', $usuarioId);
        $this->db->bind(':unombre', $usuarioNombre);
        $this->db->bind(':motivo', ($motivo === null || $motivo === '') ? null : $motivo);
        $this->db->bind(':asesor', $s['asesor']);
        $this->db->bind(':dn', $s['dn']);
        $this->db->bind(':metodo', $s['pago_metodo']);
        $this->db->bind(':cuenta', $s['pago_cuenta_texto']);
        $this->db->bind(':ref', $s['pago_referencia']);
        $this->db->bind(':pid', $s['pago_comprobante_public_id']);
        $this->db->bind(':ver', $s['pago_comprobante_version']);
        $this->db->bind(':fmt', $s['pago_comprobante_formato']);
        $this->db->execute();
    }

    // Cuántas ventas esperan validación (panel de MEGATAE)
    // Resumen para el aviso de nuevas ventas por validar: cuántas hay, la marca de tiempo
    // de la venta más reciente (la fija el trigger al sacar la venta) y quién la hizo.
    public function resumenPorValidar()
    {
        $this->db->query("SELECT COUNT(*) AS total,
                                 UNIX_TIMESTAMP(MAX(fecha_registro_venta)) AS ts
                          FROM chip_esim WHERE estatus = 'POR_VALIDAR'");
        $r = $this->db->single();
        $resumen = [
            'total'  => (int) ($r['total'] ?? 0),
            'ts'     => (int) ($r['ts'] ?? 0),
            'asesor' => '',
        ];
        if ($resumen['total'] > 0) {
            $this->db->query("SELECT asesor FROM chip_esim WHERE estatus = 'POR_VALIDAR'
                              ORDER BY fecha_registro_venta DESC, id DESC LIMIT 1");
            $u = $this->db->single();
            $resumen['asesor'] = (string) ($u['asesor'] ?? '');
        }
        return $resumen;
    }

    public function contarPorValidar()
    {
        $this->db->query("SELECT COUNT(*) AS total FROM chip_esim WHERE estatus = 'POR_VALIDAR'");
        $fila = $this->db->single();
        return (int) $fila['total'];
    }

    // Datos del comprobante de pago de una venta (para el visor protegido).
    public function getComprobante($id)
    {
        $this->db->query("SELECT id, pago_comprobante_public_id AS public_id,
                                 pago_comprobante_version AS version,
                                 pago_comprobante_formato AS formato
                          FROM chip_esim
                          WHERE id = :id AND pago_comprobante_public_id IS NOT NULL");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    // Compañías distintas ya cargadas en stock (para el select de filtro
    // del reporte de ventas).
    public function getCompaniasDistintas()
    {
        $sql = "SELECT DISTINCT compania
                FROM chip_esim
                WHERE compania IS NOT NULL AND compania <> ''
                ORDER BY compania";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    // Stock DISPONIBLE agrupado por compañía + tipo de SIM + producto + precio.
    // Usado en el dashboard de ACTIVACION para ver de un vistazo cuánto
    // inventario queda por cada combinación.
    public function getStockDisponiblePorCompaniaProductoPrecio()
    {
        $sql = "SELECT compania, tipo_sim, producto, precio, COUNT(*) AS cantidad
                FROM chip_esim
                WHERE estatus = 'DISPONIBLE'
                GROUP BY compania, tipo_sim, producto, precio
                ORDER BY compania, tipo_sim, producto, precio";

        $this->db->query($sql);
        return $this->db->resultSet();
    }

    // Ventas realizadas HOY por un vendedor (cualquier estatus: pendiente,
    // exitoso o rechazado cuentan como "venta realizada"). Se basa en
    // fecha_registro_venta. Usado en el dashboard de VENDEDOR.
    public function getVentasHoyPorAsesor($asesor)
    {
        $sql = "SELECT id, icc, dn, compania, tipo_sim, producto, precio, recarga, comision, tipo_venta,
                       fecha_registro_venta, estatus, comentario_rechazo
                FROM chip_esim
                WHERE asesor = :asesor
                  AND DATE(fecha_registro_venta) = CURDATE()
                ORDER BY fecha_registro_venta DESC";

        $this->db->query($sql);
        $this->db->bind(':asesor', $asesor);
        return $this->db->resultSet();
    }

    // Reporte de ventas agrupado por vendedor (asesor), con filtros
    // opcionales. "Utilidad" = suma de comision.
    //
    // $filtros puede traer cualquiera de estas llaves (todas opcionales):
    //   estatus, fecha_desde, fecha_hasta, producto, compania, tipo_venta, tipo_sim
    public function getReporteVentasPorVendedor($filtros = [])
    {
        list($where, $params) = $this->condicionesReporteVentas($filtros);

        $sql = "SELECT asesor,
                       COUNT(*) AS total_ventas,
                       SUM(precio) AS suma_precio,
                       SUM(recarga) AS suma_recarga,
                       SUM(comision) AS utilidad
                FROM chip_esim
                WHERE {$where}
                GROUP BY asesor
                ORDER BY utilidad DESC";

        $this->db->query($sql);
        foreach ($params as $parametro => $valor) {
            $this->db->bind($parametro, $valor);
        }

        return $this->db->resultSet();
    }

    // Detalle: una fila por cada ICC vendido (sin agrupar), con los
    // mismos filtros que el reporte por vendedor.
    public function getDetalleVentas($filtros = [])
    {
        list($where, $params) = $this->condicionesReporteVentas($filtros);

        $sql = "SELECT id, icc, dn, compania, tipo_sim, producto, precio, recarga, comision, tipo_venta,
                       asesor, fecha_carga_stock, fecha_registro_venta, estatus,
                       validado_pago, fecha_validacion_pago, validado_usuario
                FROM chip_esim
                WHERE {$where}
                ORDER BY fecha_registro_venta DESC, id DESC";

        $this->db->query($sql);
        foreach ($params as $parametro => $valor) {
            $this->db->bind($parametro, $valor);
        }

        return $this->db->resultSet();
    }

    // Construye el WHERE + parámetros compartidos entre el reporte
    // agrupado por vendedor y el detalle de ventas.
    private function condicionesReporteVentas($filtros)
    {
        $condiciones = ["asesor IS NOT NULL AND asesor <> ''"];
        $params = [];

        if (!empty($filtros['estatus'])) {
            $condiciones[] = "estatus = :estatus";
            $params[':estatus'] = $filtros['estatus'];
        }

        if (!empty($filtros['fecha_desde'])) {
            $condiciones[] = "fecha_registro_venta >= :fecha_desde";
            $params[':fecha_desde'] = $filtros['fecha_desde'] . ' 00:00:00';
        }

        if (!empty($filtros['fecha_hasta'])) {
            $condiciones[] = "fecha_registro_venta <= :fecha_hasta";
            $params[':fecha_hasta'] = $filtros['fecha_hasta'] . ' 23:59:59';
        }

        if (!empty($filtros['producto'])) {
            $condiciones[] = "producto = :producto";
            $params[':producto'] = $filtros['producto'];
        }

        if (!empty($filtros['compania'])) {
            $condiciones[] = "compania = :compania";
            $params[':compania'] = $filtros['compania'];
        }

        if (!empty($filtros['tipo_venta'])) {
            $condiciones[] = "tipo_venta = :tipo_venta";
            $params[':tipo_venta'] = $filtros['tipo_venta'];
        }

        if (!empty($filtros['tipo_sim'])) {
            $condiciones[] = "tipo_sim = :tipo_sim";
            $params[':tipo_sim'] = $filtros['tipo_sim'];
        }

        return [implode(' AND ', $condiciones), $params];
    }

    // Marca si el pago de una venta EXITOSA fue validado o rechazado,
    // y registra quién lo hizo (validado_usuario) y cuándo
    // (fecha_validacion_pago). Solo aplica a chips en EXITOSO.
    // Una vez VALIDADO queda bloqueado (no se puede cambiar); RECHAZADO sí se
    // puede volver a gestionar.
    // Si el valor es el mismo que ya tenía, no hace nada (así no se
    // sobrescribe la fecha ni el usuario al presionar "Guardar" sin cambios).
    public function marcarValidacionPago($id, $valor, $usuario)
    {
        $sql = "UPDATE chip_esim
                SET validado_pago = :valor,
                    fecha_validacion_pago = NOW(),
                    validado_usuario = :usuario
                WHERE id = :id
                  AND estatus = 'EXITOSO'
                  AND (validado_pago IS NULL OR validado_pago = 'RECHAZADO')
                  AND (validado_pago IS NULL OR validado_pago <> :valor_chk)";

        $this->db->query($sql);
        $this->db->bind(':valor', $valor);
        $this->db->bind(':usuario', $usuario);
        $this->db->bind(':id', $id);
        $this->db->bind(':valor_chk', $valor);
        $this->db->execute();

        return $this->db->rowCount() > 0;
    }
}