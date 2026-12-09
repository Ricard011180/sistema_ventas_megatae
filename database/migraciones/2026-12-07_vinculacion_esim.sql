-- =====================================================================
-- Revisión -> Pendientes (SIM): resultado de "Consultar vinculación" (API de distribuidores).
-- Solo aplica a SIM de compañía MOVISTAR. Es informativo: la venta se sigue
-- aprobando / rechazando a mano. Ejecutar UNA sola vez, con respaldo previo.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE chip_esim
  ADD COLUMN gestion_vinculacion ENUM('VINCULADO','NO VINCULADO') NULL DEFAULT NULL COMMENT 'Resultado de la consulta de vinculación (solo MOVISTAR)',
  ADD COLUMN gestion_fecha_vinculacion DATETIME NULL DEFAULT NULL COMMENT 'Cuándo se consultó la vinculación',
  ADD COLUMN gestion_usuario_vinculacion VARCHAR(150) NULL DEFAULT NULL COMMENT 'Quién consultó la vinculación',
  ADD KEY idx_gestion_vinculacion (gestion_vinculacion);
