-- =====================================================================
-- Filtros de validación de pago (Pospago). Flujo escalonado:
--   Realizada -> Gestión de Movistar -> Gestión de vinculación -> Gestión SNS -> Gestión de llamadas
--
--  1) Movistar: se reemplazan fecha_pago_movistar / comentarios_movistar por
--     estatus_actual / estatus_pago. Pasa a vinculación solo con ACTIVO + CORRIENTE.
--  2) Vinculación: vinculacion -> gestion_vinculacion (VINCULADO / NO VINCULADO),
--     vinculacion_fecha -> gestion_fecha_vinculacion, vinculacion_usuario -> gestion_usuario_vinculacion.
--     Solo VINCULADO pasa a SNS.
--  3) Llamadas: gestion_fecha -> fecha_gestion_llamada_pago, gestion_usuario -> usuario_gestion_llamada.
--
-- Ejecutar UNA sola vez, con respaldo previo de la base.
-- ATENCIÓN: borra las columnas fecha_pago_movistar y comentarios_movistar (sus datos se pierden).
-- =====================================================================
SET NAMES utf8mb4;

-- ---------- 1) Movistar ----------
ALTER TABLE solicitudes_pospago
  ADD COLUMN estatus_actual VARCHAR(30) NULL DEFAULT NULL COMMENT 'Gestión de Movistar: estatus actual de la línea (ACTIVO pasa a vinculación)' AFTER fecha_realizada,
  ADD COLUMN estatus_pago   VARCHAR(30) NULL DEFAULT NULL COMMENT 'Gestión de Movistar: estatus de pago (CORRIENTE pasa a vinculación)' AFTER estatus_actual,
  ADD KEY idx_estatus_movistar (estatus_actual, estatus_pago);

-- Los trámites que ya habían pasado Movistar (tenían fecha de pago) conservan su avance
UPDATE solicitudes_pospago
   SET estatus_actual = 'ACTIVO', estatus_pago = 'CORRIENTE'
 WHERE fecha_pago_movistar IS NOT NULL;

ALTER TABLE solicitudes_pospago
  DROP COLUMN fecha_pago_movistar,
  DROP COLUMN comentarios_movistar;

-- ---------- 2) Vinculación ----------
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

ALTER TABLE gestion_vinculacion_log
  MODIFY vinculacion ENUM('VINCULADA','DESVINCULADO','VINCULADO','NO VINCULADO') NOT NULL;
UPDATE gestion_vinculacion_log SET vinculacion = 'VINCULADO'    WHERE vinculacion = 'VINCULADA';
UPDATE gestion_vinculacion_log SET vinculacion = 'NO VINCULADO' WHERE vinculacion = 'DESVINCULADO';
ALTER TABLE gestion_vinculacion_log
  CHANGE vinculacion gestion_vinculacion ENUM('VINCULADO','NO VINCULADO') NOT NULL,
  MODIFY archivo VARCHAR(200) NULL DEFAULT NULL COMMENT 'Nombre del archivo cargado, o API si vino de la consulta';

-- ---------- 3) Llamadas ----------
ALTER TABLE solicitudes_pospago
  CHANGE gestion_usuario usuario_gestion_llamada    VARCHAR(150) NULL DEFAULT NULL,
  CHANGE gestion_fecha       fecha_gestion_llamada_pago DATETIME NULL DEFAULT NULL COMMENT 'Fecha de la gestión de llamada; el reporte de pago toma la del día anterior',
  ADD KEY idx_fecha_llamada_pago (fecha_gestion_llamada_pago);
