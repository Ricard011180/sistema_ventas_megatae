-- =============================================================
--  DATOS DE PRUEBA · Seguimiento de planes Pospago
--  Crea 3 solicitudes ficticias para el vendedor indicado:
--    1) Realizada hace 22 días  → aparece en el aviso y en "Pendientes"
--    2) Realizada hace 25 días  → aparece en el aviso y en "Pendientes"
--    3) Realizada hace 10 días  → NO debe aparecer (aún no cumple 20 días)
--
--  ⚠ Solo para pruebas (local). NO ejecutar en producción.
--  Los clientes se llaman "PRUEBA SEGUIMIENTO ..." para borrarlos fácil (ver el final).
-- =============================================================

SET NAMES utf8mb4;

-- ▼ Ajusta estos dos valores antes de ejecutar ▼
SET @asesor_id     = 4;              -- usuario_id del VENDEDOR que hará la prueba
SET @numero_prueba = '5500000000';   -- pon TU celular (10 dígitos) para recibir el WhatsApp de prueba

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
    t.cliente, 'CIUDAD DE MEXICO', '1990-01-01', t.curp, 'prueba@ejemplo.com', @numero_prueba,
    'CALLE PRUEBA', '1', 'CENTRO', 'CUAUHTEMOC', 'CIUDAD DE MEXICO', '06000', '0000000000000',
    'ESIM', p.tipo_tramite, p.plan_id, p.nombre, p.precio_mensual, p.comision,
    'prueba/ine_frente', '1', 'jpg',
    'prueba/ine_reverso', '1', 'jpg',
    t.icc, @numero_prueba, t.orden, 'PRUEBA', DATE_SUB(NOW(), INTERVAL t.dias - 1 DAY)
FROM usuarios u
JOIN planes_pospago p ON p.plan_id = 1
JOIN (
          SELECT 22 AS dias, 'PRUEBA SEGUIMIENTO UNO'  AS cliente, 'PRUS900101HDFRRN01' AS curp, '8952000000000000001F' AS icc, 'PRUEBA-001' AS orden
    UNION SELECT 25,         'PRUEBA SEGUIMIENTO DOS',             'PRUS900101HDFRRN02',          '8952000000000000002F',        'PRUEBA-002'
    UNION SELECT 10,         'PRUEBA SEGUIMIENTO TRES',            'PRUS900101HDFRRN03',          '8952000000000000003F',        'PRUEBA-003'
) t
WHERE u.usuario_id = @asesor_id;

-- Revisa lo que se creó
SELECT id, nombre_completo, asesor_nombre, estado, numero_asignado, fecha_creacion,
       DATEDIFF(CURDATE(), fecha_creacion) AS dias
FROM solicitudes_pospago
WHERE nombre_completo LIKE 'PRUEBA SEGUIMIENTO%'
ORDER BY id;


-- =============================================================
--  REINICIAR la prueba (vuelve a mostrar el aviso, sin borrar las solicitudes):
--
-- UPDATE solicitudes_pospago
--    SET fecha_confirmacion_seguimiento = NULL,
--        seguimiento_public_id = NULL, seguimiento_version = NULL,
--        seguimiento_formato = NULL, seguimiento_fecha = NULL
--  WHERE nombre_completo LIKE 'PRUEBA SEGUIMIENTO%';
--
--  BORRAR los datos de prueba al terminar:
--
-- DELETE FROM solicitudes_pospago WHERE nombre_completo LIKE 'PRUEBA SEGUIMIENTO%';
-- =============================================================
