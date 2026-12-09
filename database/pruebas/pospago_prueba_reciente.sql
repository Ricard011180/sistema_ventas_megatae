-- =============================================================
--  DATOS DE PRUEBA · 2 solicitudes Pospago recientes (menos de 20 días)
--    1) Realizada hace 5 días
--    2) Realizada hace 12 días
--  Como no cumplen 20 días, NO deben aparecer en Seguimiento de pagos
--  ni en el aviso del vendedor. Sí aparecen en Solicitudes y en Gestión de Movistar.
--
--  ⚠ Solo para pruebas (local). NO ejecutar en producción.
--  Los clientes se llaman "PRUEBA POSPAGO ..." para borrarlos fácil (ver el final).
-- =============================================================

SET NAMES utf8mb4;

-- ▼ Ajusta estos valores antes de ejecutar ▼
SET @asesor_id = 4;   -- usuario_id del VENDEDOR dueño de las solicitudes

INSERT INTO solicitudes_pospago (
    fecha_creacion, estado, asesor_id, asesor_nombre,
    nombre_completo, estado_nacimiento, fecha_nacimiento, curp, correo, telefono_contacto,
    ine_calle, ine_numero, ine_colonia, ine_municipio, ine_estado, ine_cp, ine_ocr,
    tipo_sim, tipo_tramite, plan_id, plan_nombre, plan_precio, plan_comision,
    ine_frente_public_id, ine_frente_version, ine_frente_formato,
    ine_reverso_public_id, ine_reverso_version, ine_reverso_formato,
    icc, numero_asignado, numero_orden, usuario_realizada, fecha_realizada
)
SELECT
    DATE_SUB(CURDATE(), INTERVAL t.dias DAY), 'REALIZADA', u.usuario_id, CONCAT(u.nombre, ' ', u.apellido),
    t.cliente, 'CIUDAD DE MEXICO', '1990-01-01', t.curp, 'prueba@ejemplo.com', t.numero,
    'CALLE PRUEBA', '1', 'CENTRO', 'CUAUHTEMOC', 'CIUDAD DE MEXICO', '06000', '0000000000000',
    'ESIM', p.tipo_tramite, p.plan_id, p.nombre, p.precio_mensual, p.comision,
    'prueba/ine_frente', '1', 'jpg',
    'prueba/ine_reverso', '1', 'jpg',
    t.icc, t.numero, t.orden, 'PRUEBA', DATE_SUB(NOW(), INTERVAL t.dias - 1 DAY)
FROM usuarios u
JOIN planes_pospago p ON p.plan_id = 1
JOIN (
          SELECT 5 AS dias, 'PRUEBA POSPAGO UNO' AS cliente, 'PRUP900101HDFRRN01' AS curp, '8952000000000000011F' AS icc, 'PRUEBA-011' AS orden, '5500000011' AS numero
    UNION SELECT 12,        'PRUEBA POSPAGO DOS',            'PRUP900101HDFRRN02',          '8952000000000000012F',        'PRUEBA-012',          '5500000012'
) t
WHERE u.usuario_id = @asesor_id;

-- Revisa lo que se creó
SELECT id, nombre_completo, asesor_nombre, estado, numero_asignado, fecha_creacion,
       DATEDIFF(CURDATE(), fecha_creacion) AS dias
FROM solicitudes_pospago
WHERE nombre_completo LIKE 'PRUEBA POSPAGO%'
ORDER BY id;


-- =============================================================
--  BORRAR los datos de prueba al terminar:
--
-- DELETE FROM solicitudes_pospago WHERE nombre_completo LIKE 'PRUEBA POSPAGO%';
-- =============================================================
