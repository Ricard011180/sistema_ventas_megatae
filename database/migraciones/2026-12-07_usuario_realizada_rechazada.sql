-- =====================================================================
-- Renombra las columnas de quién marcó la solicitud como Realizada / Rechazada:
--   realizada_por -> usuario_realizada
--   rechazada_por -> usuario_rechazada
-- Los datos se conservan. Ejecutar UNA sola vez, con respaldo previo,
-- y al mismo tiempo que se sube el código que usa los nombres nuevos.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE solicitudes_pospago
  CHANGE realizada_por usuario_realizada VARCHAR(150) NULL DEFAULT NULL,
  CHANGE rechazada_por usuario_rechazada VARCHAR(150) NULL DEFAULT NULL;
