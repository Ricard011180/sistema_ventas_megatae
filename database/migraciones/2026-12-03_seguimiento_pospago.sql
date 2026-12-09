-- =============================================================
--  Migración: Seguimiento de planes Pospago (recordatorio del primer pago)
--  Fecha: 2026-12-03
--  Ejecutar UNA vez en cada base existente (local y producción):
--    mysql -u USUARIO -p NOMBRE_BASE < database/migraciones/2026-12-03_seguimiento_pospago.sql
--  (o pegar en phpMyAdmin → SQL)
-- =============================================================

SET NAMES utf8mb4;

ALTER TABLE solicitudes_pospago
  ADD COLUMN fecha_confirmacion_seguimiento DATETIME     NULL DEFAULT NULL COMMENT 'Cuándo el vendedor confirmó el aviso de seguimiento (Enterado)',
  ADD COLUMN seguimiento_public_id         VARCHAR(255) NULL DEFAULT NULL COMMENT 'Captura de WhatsApp (Cloudinary, privada)',
  ADD COLUMN seguimiento_version           VARCHAR(20)  NULL DEFAULT NULL,
  ADD COLUMN seguimiento_formato           VARCHAR(10)  NULL DEFAULT NULL,
  ADD COLUMN seguimiento_fecha             DATETIME     NULL DEFAULT NULL COMMENT 'Cuándo se subió la evidencia',
  ADD KEY idx_seguimiento (asesor_id, estado, seguimiento_fecha);
