-- =====================================================================
-- PRODUCCIÓN · solicitudes_pospago
-- Deja la tabla de producción igual que la local. Junta, solo para esta tabla, lo de:
--   2026-12-03_seguimiento_pospago.sql        (seguimiento del primer pago)
--   2026-12-05_filtros_validacion_pago.sql    (estatus, vinculación y llamadas)
--   2026-12-07_usuario_realizada_rechazada.sql
--   2026-12-08_pospago_bait.sql               (compania_original, imei)
--
-- NO toca otras tablas (planes_pospago, gestion_vinculacion_log, chip_esim): esas llevan
-- su propia parte de las migraciones.
--
-- Ejecutar UNA sola vez, con respaldo previo de la base (MySQL 8.4 / MariaDB).
-- Datos: se conservan. Solo se borran fecha_pago_movistar y comentarios_movistar,
-- y quien tenía fecha de pago queda como ACTIVO / CORRIENTE (conserva su avance).
-- =====================================================================
SET NAMES utf8mb4;

-- ---------- 1) Gestión de estatus (antes "Movistar") ----------
ALTER TABLE solicitudes_pospago
  ADD COLUMN estatus_actual VARCHAR(30) NULL DEFAULT NULL COMMENT 'Gestión de estatus: estatus actual de la línea' AFTER fecha_realizada,
  ADD COLUMN estatus_pago   VARCHAR(30) NULL DEFAULT NULL COMMENT 'Gestión de estatus: estatus de pago (solo MOVISTAR)' AFTER estatus_actual,
  ADD KEY idx_estatus_movistar (estatus_actual, estatus_pago);

UPDATE solicitudes_pospago
   SET estatus_actual = 'ACTIVO', estatus_pago = 'CORRIENTE'
 WHERE fecha_pago_movistar IS NOT NULL;

ALTER TABLE solicitudes_pospago
  DROP COLUMN fecha_pago_movistar,
  DROP COLUMN comentarios_movistar;

-- ---------- 2) Vinculación: vinculacion -> gestion_vinculacion (VINCULADO / NO VINCULADO) ----------
ALTER TABLE solicitudes_pospago
  MODIFY vinculacion ENUM('VINCULADA','DESVINCULADO','VINCULADO','NO VINCULADO') NULL DEFAULT NULL;
UPDATE solicitudes_pospago SET vinculacion = 'VINCULADO'    WHERE vinculacion = 'VINCULADA';
UPDATE solicitudes_pospago SET vinculacion = 'NO VINCULADO' WHERE vinculacion = 'DESVINCULADO';

ALTER TABLE solicitudes_pospago
  DROP KEY idx_vinculacion,
  CHANGE vinculacion         gestion_vinculacion         ENUM('VINCULADO','NO VINCULADO') NULL DEFAULT NULL,
  CHANGE vinculacion_usuario gestion_usuario_vinculacion VARCHAR(150) NULL DEFAULT NULL,
  CHANGE vinculacion_fecha   gestion_fecha_vinculacion   DATETIME NULL DEFAULT NULL,
  ADD KEY idx_gestion_vinculacion (gestion_vinculacion);

-- ---------- 3) Llamadas ----------
ALTER TABLE solicitudes_pospago
  CHANGE gestion_usuario usuario_gestion_llamada    VARCHAR(150) NULL DEFAULT NULL,
  CHANGE gestion_fecha   fecha_gestion_llamada_pago DATETIME NULL DEFAULT NULL COMMENT 'Fecha de la gestión de llamada; el reporte de pago toma la del día anterior',
  ADD KEY idx_fecha_llamada_pago (fecha_gestion_llamada_pago);

-- ---------- 4) Quién marcó Realizada / Rechazada ----------
ALTER TABLE solicitudes_pospago
  CHANGE realizada_por usuario_realizada VARCHAR(150) NULL DEFAULT NULL,
  CHANGE rechazada_por usuario_rechazada VARCHAR(150) NULL DEFAULT NULL;

-- ---------- 5) Seguimiento del primer pago ----------
ALTER TABLE solicitudes_pospago
  ADD COLUMN fecha_confirmacion_seguimiento DATETIME     NULL DEFAULT NULL COMMENT 'Cuándo el vendedor confirmó el aviso de seguimiento (Enterado)' AFTER fecha_reproceso,
  ADD COLUMN seguimiento_public_id          VARCHAR(255) NULL DEFAULT NULL COMMENT 'Captura de WhatsApp (Cloudinary, privada)' AFTER fecha_confirmacion_seguimiento,
  ADD COLUMN seguimiento_version            VARCHAR(20)  NULL DEFAULT NULL AFTER seguimiento_public_id,
  ADD COLUMN seguimiento_formato            VARCHAR(10)  NULL DEFAULT NULL AFTER seguimiento_version,
  ADD COLUMN seguimiento_fecha              DATETIME     NULL DEFAULT NULL COMMENT 'Cuándo se subió la evidencia' AFTER seguimiento_formato,
  ADD KEY idx_seguimiento (asesor_id, estado, seguimiento_fecha);

-- ---------- 6) BAIT: compañía del trámite e IMEI (lo existente queda MOVISTAR) ----------
ALTER TABLE solicitudes_pospago
  ADD COLUMN compania_original ENUM('MOVISTAR','BAIT') NOT NULL DEFAULT 'MOVISTAR'
      COMMENT 'Compañía con la que se capturó el trámite' AFTER numero_asignado,
  ADD COLUMN imei VARCHAR(17) NULL DEFAULT NULL
      COMMENT 'IMEI del equipo (13 a 17 dígitos)' AFTER modelo_equipo,
  ADD KEY idx_compania_original (compania_original);
