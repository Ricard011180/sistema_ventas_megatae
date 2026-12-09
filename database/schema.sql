-- =============================================================
--  Sistema Ventas · MEGATAE
--  Estructura de la base de datos (tablas + triggers) y datos iniciales.
--  Generado desde MariaDB 10.4. Compatible con MySQL 5.7+ / MariaDB 10.2+.
--
--  Uso:
--    1. Crea la base:  CREATE DATABASE sistema_ventas CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
--    2. Importa este archivo en ella (phpMyAdmin → Importar, o):
--         mysql -u root -p sistema_ventas < database/schema.sql
--    3. Pon el nombre de la base en app/config.php (DB_NAME).
--    4. Crea el primer usuario ADMIN (ver el final de este archivo).
-- =============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chip_esim` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `icc` varchar(22) NOT NULL,
  `dn` varchar(20) DEFAULT NULL,
  `compania` varchar(50) NOT NULL,
  `tipo_sim` enum('ESIM','FISICA') NOT NULL DEFAULT 'ESIM',
  `fecha_carga_stock` date NOT NULL,
  `asesor` varchar(150) DEFAULT NULL,
  `producto` varchar(100) DEFAULT NULL,
  `precio` decimal(10,2) DEFAULT NULL,
  `recarga` decimal(10,2) DEFAULT NULL,
  `comision` decimal(10,2) DEFAULT NULL,
  `tipo_venta` enum('PUBLICIDAD','ORGANICO','EVENTO') DEFAULT NULL,
  `fecha_registro_venta` datetime DEFAULT NULL,
  `estatus` enum('DISPONIBLE','POR_VALIDAR','PENDIENTE','EXITOSO','RECHAZADO') NOT NULL DEFAULT 'DISPONIBLE',
  `comentario_rechazo` varchar(255) DEFAULT NULL,
  `validado_pago` enum('VALIDADO','RECHAZADO') DEFAULT NULL,
  `fecha_validacion_pago` datetime DEFAULT NULL,
  `validado_usuario` varchar(150) DEFAULT NULL,
  `pago_metodo` enum('TRANSFERENCIA','DEPOSITO','EFECTIVO') DEFAULT NULL,
  `pago_cuenta_id` int(11) DEFAULT NULL,
  `pago_cuenta_texto` varchar(200) DEFAULT NULL,
  `pago_referencia` varchar(40) DEFAULT NULL,
  `pago_comprobante_public_id` varchar(255) DEFAULT NULL,
  `pago_comprobante_version` varchar(20) DEFAULT NULL,
  `pago_comprobante_formato` varchar(10) DEFAULT NULL,
  `validacion_megatae` varchar(150) DEFAULT NULL,
  `fecha_validacion_megatae` datetime DEFAULT NULL,
  `asesor_antes` varchar(150) DEFAULT NULL,
  `dn_antes` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `icc` (`icc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_chip_esim_fecha_carga` BEFORE INSERT ON `chip_esim` FOR EACH ROW BEGIN
  SET NEW.fecha_carga_stock = CURDATE();
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_chip_esim_fecha_venta` BEFORE UPDATE ON `chip_esim` FOR EACH ROW BEGIN
  IF OLD.estatus = 'DISPONIBLE' AND NEW.estatus IN ('POR_VALIDAR', 'PENDIENTE') THEN
    SET NEW.fecha_registro_venta = NOW();
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuentas_pago` (
  `cuenta_id` int(11) NOT NULL AUTO_INCREMENT,
  `metodo` enum('TRANSFERENCIA','DEPOSITO') NOT NULL,
  `banco` varchar(60) NOT NULL,
  `cuenta` varchar(30) DEFAULT NULL,
  `clabe` varchar(20) DEFAULT NULL,
  `numero_deposito` varchar(30) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`cuenta_id`),
  UNIQUE KEY `uq_cuenta` (`metodo`,`banco`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gestion_llamada_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `solicitud_id` int(11) NOT NULL,
  `gestion` enum('CONTESTO','BUZON','NO_EXISTE','ACTIVA_CONTESTO','ACTIVA_NO_CONTESTO') NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_nombre` varchar(150) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_solicitud` (`solicitud_id`),
  KEY `idx_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gestion_sns_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `solicitud_id` int(11) NOT NULL,
  `compania` enum('MOVISTAR','AT&T','TELCEL','BAIT') NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_nombre` varchar(150) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_solicitud` (`solicitud_id`),
  KEY `idx_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gestion_vinculacion_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `solicitud_id` int(11) NOT NULL,
  `gestion_vinculacion` enum('VINCULADO','NO VINCULADO') NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_nombre` varchar(150) NOT NULL,
  `archivo` varchar(200) DEFAULT NULL COMMENT 'Nombre del archivo cargado, o API si vino de la consulta',
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_solicitud` (`solicitud_id`),
  KEY `idx_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ofertas` (
  `oferta_id` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(150) DEFAULT NULL,
  `imagen` varchar(255) NOT NULL,
  `creado_por` varchar(150) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`oferta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `planes_pospago` (
  `plan_id` int(11) NOT NULL AUTO_INCREMENT,
  `compania` enum('MOVISTAR','BAIT') NOT NULL DEFAULT 'MOVISTAR' COMMENT 'Compañía a la que pertenece el plan',
  `nombre` varchar(60) NOT NULL,
  `tipo_tramite` enum('PORTABILIDAD','PREPAGO') NOT NULL,
  `datos` varchar(40) DEFAULT NULL,
  `precio_mensual` decimal(10,2) NOT NULL,
  `comision` decimal(10,2) NOT NULL DEFAULT 0.00,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`plan_id`),
  UNIQUE KEY `uq_plan` (`compania`,`nombre`,`tipo_tramite`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `producto` (
  `producto_id` int(11) NOT NULL AUTO_INCREMENT,
  `producto` enum('PUNTO','PREPAGO','PORTABILIDAD') NOT NULL,
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `recarga` decimal(10,2) NOT NULL DEFAULT 0.00,
  `comision` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tipo` enum('ESIM','PLANES DE RENTA','FISICA') NOT NULL,
  PRIMARY KEY (`producto_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `rol_id` int(11) NOT NULL AUTO_INCREMENT,
  `rol` enum('ADMIN','ENCARGADO','ACTIVACION','CAPTURA','VENDEDOR','MEGATAE') NOT NULL,
  PRIMARY KEY (`rol_id`),
  UNIQUE KEY `rol` (`rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `solicitudes_pospago` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `compania_original` enum('MOVISTAR','BAIT') NOT NULL DEFAULT 'MOVISTAR' COMMENT 'Compañía con la que se capturó el trámite',
  `icc` varchar(22) DEFAULT NULL,
  `numero_asignado` char(10) DEFAULT NULL,
  `fecha_creacion` date NOT NULL,
  `estado` enum('REVISION','REALIZADA','RECHAZADA') NOT NULL DEFAULT 'REVISION',
  `asesor_id` int(11) DEFAULT NULL,
  `asesor_nombre` varchar(150) NOT NULL,
  `nombre_completo` varchar(150) NOT NULL,
  `estado_nacimiento` varchar(60) NOT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `curp` char(18) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `telefono_contacto` char(10) NOT NULL,
  `ine_calle` varchar(120) NOT NULL,
  `ine_numero` varchar(30) DEFAULT NULL,
  `ine_mz` varchar(30) DEFAULT NULL,
  `ine_lt` varchar(30) DEFAULT NULL,
  `ine_colonia` varchar(100) DEFAULT NULL,
  `ine_municipio` varchar(100) NOT NULL,
  `ine_estado` varchar(100) NOT NULL,
  `ine_cp` char(5) NOT NULL,
  `ine_ocr` varchar(13) NOT NULL,
  `tipo_sim` enum('ESIM','FISICA','ENTREGA_INMEDIATA') NOT NULL,
  `modelo_equipo` varchar(100) DEFAULT NULL,
  `imei` varchar(17) DEFAULT NULL COMMENT 'IMEI del equipo (13 a 17 dígitos)',
  `entrega_calle` varchar(120) DEFAULT NULL,
  `entrega_numero` varchar(30) DEFAULT NULL,
  `entrega_mz` varchar(30) DEFAULT NULL,
  `entrega_lt` varchar(30) DEFAULT NULL,
  `entrega_colonia` varchar(100) DEFAULT NULL,
  `entrega_municipio` varchar(100) DEFAULT NULL,
  `entrega_estado` varchar(100) DEFAULT NULL,
  `entrega_cp` char(5) DEFAULT NULL,
  `entrega_entre_calle1` varchar(120) DEFAULT NULL,
  `entrega_entre_calle2` varchar(120) DEFAULT NULL,
  `entrega_referencias` varchar(255) DEFAULT NULL,
  `tipo_tramite` enum('PORTABILIDAD','PREPAGO') NOT NULL,
  `plan_id` int(11) NOT NULL,
  `plan_nombre` varchar(60) NOT NULL,
  `plan_precio` decimal(10,2) NOT NULL,
  `plan_comision` decimal(10,2) NOT NULL DEFAULT 0.00,
  `numero_a_portar` char(10) DEFAULT NULL,
  `nip` char(4) DEFAULT NULL,
  `ine_frente_public_id` varchar(255) NOT NULL,
  `ine_frente_version` varchar(20) NOT NULL,
  `ine_frente_formato` varchar(10) NOT NULL,
  `ine_reverso_public_id` varchar(255) NOT NULL,
  `ine_reverso_version` varchar(20) NOT NULL,
  `ine_reverso_formato` varchar(10) NOT NULL,
  `comprobante_estado` enum('PENDIENTE','RECIBIDO') NOT NULL DEFAULT 'PENDIENTE',
  `comprobante_public_id` varchar(255) DEFAULT NULL,
  `comprobante_version` varchar(20) DEFAULT NULL,
  `comprobante_formato` varchar(10) DEFAULT NULL,
  `comprobante_fecha` datetime DEFAULT NULL,
  `numero_orden` varchar(40) DEFAULT NULL,
  `usuario_realizada` varchar(150) DEFAULT NULL,
  `fecha_realizada` datetime DEFAULT NULL,
  `estatus_actual` varchar(30) DEFAULT NULL COMMENT 'Gestión de Movistar: estatus actual de la línea (ACTIVO pasa a vinculación)',
  `estatus_pago` varchar(30) DEFAULT NULL COMMENT 'Gestión de Movistar: estatus de pago (CORRIENTE pasa a vinculación)',
  `movistar_actualizado` datetime DEFAULT NULL,
  `compania_telefonica_sns` enum('MOVISTAR','AT&T','TELCEL','BAIT') DEFAULT NULL,
  `gestion_llamada` enum('CONTESTO','BUZON','NO_EXISTE','ACTIVA_CONTESTO','ACTIVA_NO_CONTESTO') DEFAULT NULL,
  `usuario_gestion_llamada` varchar(150) DEFAULT NULL,
  `fecha_gestion_llamada_pago` datetime DEFAULT NULL COMMENT 'Fecha de la gestión de llamada; el reporte de pago toma la del día anterior',
  `gestion_sns_usuario` varchar(150) DEFAULT NULL,
  `gestion_sns_fecha` datetime DEFAULT NULL,
  `gestion_vinculacion` enum('VINCULADO','NO VINCULADO') DEFAULT NULL,
  `gestion_usuario_vinculacion` varchar(150) DEFAULT NULL,
  `gestion_fecha_vinculacion` datetime DEFAULT NULL,
  `motivo_rechazo` enum('DATOS_PERSONALES_ERRONEOS','LISTA_NEGRA') DEFAULT NULL,
  `comentario_rechazo` text DEFAULT NULL,
  `usuario_rechazada` varchar(150) DEFAULT NULL,
  `fecha_rechazo` datetime DEFAULT NULL,
  `fecha_reproceso` datetime DEFAULT NULL,
  `control_sim_enviado` datetime DEFAULT NULL,
  `fecha_confirmacion_seguimiento` datetime DEFAULT NULL COMMENT 'Cuándo el vendedor confirmó el aviso de seguimiento (Enterado)',
  `seguimiento_public_id` varchar(255) DEFAULT NULL COMMENT 'Captura de WhatsApp (Cloudinary, privada)',
  `seguimiento_version` varchar(20) DEFAULT NULL,
  `seguimiento_formato` varchar(10) DEFAULT NULL,
  `seguimiento_fecha` datetime DEFAULT NULL COMMENT 'Cuándo se subió la evidencia',
  PRIMARY KEY (`id`),
  KEY `idx_fecha` (`fecha_creacion`),
  KEY `idx_estado` (`estado`),
  KEY `idx_curp` (`curp`),
  KEY `idx_asesor` (`asesor_id`),
  KEY `idx_num_asignado` (`numero_asignado`),
  KEY `idx_gestion` (`gestion_llamada`),
  KEY `fk_pos_plan` (`plan_id`),
  KEY `idx_sns` (`compania_telefonica_sns`),
  KEY `idx_icc` (`icc`),
  KEY `idx_control_sim` (`control_sim_enviado`),
  KEY `idx_motivo_rechazo` (`motivo_rechazo`),
  KEY `idx_seguimiento` (`asesor_id`,`estado`,`seguimiento_fecha`),
  KEY `idx_estatus_movistar` (`estatus_actual`,`estatus_pago`),
  KEY `idx_gestion_vinculacion` (`gestion_vinculacion`),
  KEY `idx_fecha_llamada_pago` (`fecha_gestion_llamada_pago`),
  KEY `idx_compania_original` (`compania_original`),
  CONSTRAINT `fk_pos_plan` FOREIGN KEY (`plan_id`) REFERENCES `planes_pospago` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `usuario_id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `rol_id` int(11) NOT NULL,
  PRIMARY KEY (`usuario_id`),
  UNIQUE KEY `correo` (`correo`),
  KEY `fk_usuarios_rol` (`rol_id`),
  CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`rol_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `validacion_pago_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `chip_id` int(11) NOT NULL,
  `icc` varchar(22) NOT NULL,
  `accion` enum('VALIDADO','RECHAZADO') NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_nombre` varchar(150) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `motivo` varchar(255) DEFAULT NULL,
  `asesor` varchar(150) DEFAULT NULL,
  `dn` varchar(20) DEFAULT NULL,
  `pago_metodo` varchar(20) DEFAULT NULL,
  `pago_cuenta_texto` varchar(200) DEFAULT NULL,
  `pago_referencia` varchar(40) DEFAULT NULL,
  `comprobante_public_id` varchar(255) DEFAULT NULL,
  `comprobante_version` varchar(20) DEFAULT NULL,
  `comprobante_formato` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chip` (`chip_id`),
  KEY `idx_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- =============================================================
--  Datos iniciales
-- =============================================================

-- Roles del sistema (los IDs se usan en el código; no los cambies)
INSERT INTO `roles` VALUES (1,'ADMIN');
INSERT INTO `roles` VALUES (2,'ENCARGADO');
INSERT INTO `roles` VALUES (3,'ACTIVACION');
INSERT INTO `roles` VALUES (4,'CAPTURA');
INSERT INTO `roles` VALUES (5,'VENDEDOR');
INSERT INTO `roles` VALUES (6,'MEGATAE');

-- Planes Pospago (edítalos según la oferta vigente)
INSERT INTO `planes_pospago` VALUES (1,'MOVISTAR','Pro 11','PORTABILIDAD','22 GB',105.00,52.00,1,1);
INSERT INTO `planes_pospago` VALUES (2,'MOVISTAR','Pro 13','PORTABILIDAD','26 GB',120.00,20.00,1,2);
INSERT INTO `planes_pospago` VALUES (3,'MOVISTAR','Pro30','PREPAGO','60 GB',349.00,50.00,1,3);
INSERT INTO `planes_pospago` VALUES (4,'MOVISTAR','Pro Ilimitado 60','PREPAGO',NULL,599.00,10.00,1,4);
INSERT INTO `planes_pospago` VALUES (5,'BAIT','PLAN 1','PREPAGO',NULL,249.00,225.00,1,101);
INSERT INTO `planes_pospago` VALUES (6,'BAIT','PLAN 2','PREPAGO',NULL,339.00,306.00,1,102);
INSERT INTO `planes_pospago` VALUES (7,'BAIT','PLAN 1','PORTABILIDAD',NULL,199.00,180.00,1,103);
INSERT INTO `planes_pospago` VALUES (8,'BAIT','PLAN 2','PORTABILIDAD',NULL,249.00,225.00,1,104);
INSERT INTO `planes_pospago` VALUES (9,'BAIT','PLAN 3','PORTABILIDAD',NULL,339.00,306.00,1,105);

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================
--  Primer usuario ADMIN
--  La contraseña se guarda cifrada (bcrypt). Genera el hash con:
--    C:\xampp\php\php.exe -r "echo password_hash('TU_CONTRASEÑA', PASSWORD_BCRYPT);"
--  y pégalo abajo antes de quitar el comentario:
--
-- INSERT INTO usuarios (nombre, apellido, correo, contrasena, rol_id)
-- VALUES ('Admin', 'Sistema', 'admin@tu-dominio.com', 'PEGA_AQUI_EL_HASH', 1);
-- =============================================================
