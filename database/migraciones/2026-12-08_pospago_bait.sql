-- =====================================================================
-- Pospago BAIT: Pospago maneja dos compañías, MOVISTAR y BAIT.
--   * solicitudes_pospago.compania_original: compañía con la que se capturó el trámite
--     (los trámites existentes quedan como MOVISTAR).
--   * solicitudes_pospago.imei: IMEI del equipo (13 a 17 dígitos; se pide en BAIT).
--   * planes_pospago.compania: cada plan pertenece a una compañía.
--   * Planes BAIT iniciales (precio mensual y comisión).
-- Ejecutar UNA sola vez, con respaldo previo.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE solicitudes_pospago
  ADD COLUMN compania_original ENUM('MOVISTAR','BAIT') NOT NULL DEFAULT 'MOVISTAR'
      COMMENT 'Compañía con la que se capturó el trámite' AFTER id,
  ADD COLUMN imei VARCHAR(17) NULL DEFAULT NULL
      COMMENT 'IMEI del equipo (13 a 17 dígitos)' AFTER modelo_equipo,
  ADD KEY idx_compania_original (compania_original);

ALTER TABLE planes_pospago
  ADD COLUMN compania ENUM('MOVISTAR','BAIT') NOT NULL DEFAULT 'MOVISTAR'
      COMMENT 'Compañía a la que pertenece el plan' AFTER plan_id,
  DROP INDEX uq_plan,
  ADD UNIQUE KEY uq_plan (compania, nombre, tipo_tramite);

INSERT INTO planes_pospago (compania, nombre, tipo_tramite, datos, precio_mensual, comision, activo, orden) VALUES
  ('BAIT', 'PLAN 1', 'PREPAGO',      NULL, 249.00, 225.00, 1, 101),
  ('BAIT', 'PLAN 2', 'PREPAGO',      NULL, 339.00, 306.00, 1, 102),
  ('BAIT', 'PLAN 1', 'PORTABILIDAD', NULL, 199.00, 180.00, 1, 103),
  ('BAIT', 'PLAN 2', 'PORTABILIDAD', NULL, 249.00, 225.00, 1, 104),
  ('BAIT', 'PLAN 3', 'PORTABILIDAD', NULL, 339.00, 306.00, 1, 105);
