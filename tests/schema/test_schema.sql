/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19-12.3.2-MariaDB, for Linux (x86_64)
--
-- Host: 127.0.0.1    Database: epgylzqu_parking_finguer_v2_dev
-- ------------------------------------------------------
-- Server version	12.3.2-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `carro_compra`
--

DROP TABLE IF EXISTS `carro_compra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `carro_compra` (
  `id` int(1) NOT NULL AUTO_INCREMENT,
  `session` varchar(64) NOT NULL,
  `subtotal_sin_iva` decimal(10,2) DEFAULT NULL,
  `iva_total` decimal(10,2) DEFAULT NULL,
  `total_con_iva` decimal(10,2) DEFAULT NULL,
  `lineas_json` longtext DEFAULT NULL,
  `hash` char(64) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_carro_compra_session` (`session`)
) ENGINE=InnoDB AUTO_INCREMENT=1348 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `facturas`
--

DROP TABLE IF EXISTS `facturas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `facturas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `numero` varchar(50) NOT NULL,
  `serie` varchar(55) NOT NULL,
  `reserva_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_uuid` binary(16) NOT NULL,
  `emisor_id` bigint(20) unsigned NOT NULL,
  `emisor_nombre_legal` varchar(255) NOT NULL,
  `emisor_nif` varchar(20) NOT NULL,
  `emisor_direccion` varchar(255) NOT NULL,
  `emisor_cp` varchar(10) NOT NULL,
  `emisor_ciudad` varchar(100) NOT NULL,
  `emisor_pais` varchar(100) NOT NULL,
  `fecha_emision` datetime NOT NULL,
  `moneda` char(3) NOT NULL DEFAULT 'EUR',
  `subtotal` decimal(10,2) NOT NULL,
  `impuesto_total` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `estado` enum('borrador','emitida','anulada') NOT NULL DEFAULT 'emitida',
  `tipo` enum('normal','rectificativa') NOT NULL DEFAULT 'normal',
  `rectifica_factura_id` bigint(20) unsigned DEFAULT NULL,
  `facturar_a_nombre` varchar(255) NOT NULL,
  `facturar_a_empresa` varchar(255) DEFAULT NULL,
  `facturar_a_nif` varchar(50) DEFAULT NULL,
  `facturar_a_direccion` varchar(255) DEFAULT NULL,
  `facturar_a_ciudad` varchar(100) DEFAULT NULL,
  `facturar_a_cp` varchar(20) DEFAULT NULL,
  `facturar_a_pais` varchar(100) DEFAULT NULL,
  `facturar_a_email` varchar(150) NOT NULL,
  `verifactu_hash` varchar(128) DEFAULT NULL,
  `verifactu_estado` enum('pendiente','enviado','aceptado','rechazado') NOT NULL DEFAULT 'pendiente',
  `verifactu_id_registro` varchar(100) DEFAULT NULL,
  `verifactu_qr_texto` text DEFAULT NULL,
  `verifactu_xml` longtext DEFAULT NULL,
  `verifactu_respuesta` longtext DEFAULT NULL,
  `hash_interno` varchar(64) DEFAULT NULL,
  `hash_interno_anterior` varchar(64) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_numero` (`numero`),
  UNIQUE KEY `ux_facturas_reserva` (`reserva_id`),
  KEY `idx_reserva` (`reserva_id`),
  KEY `idx_facturas_emisor` (`emisor_id`),
  KEY `ix_facturas_usuario_uuid` (`usuario_uuid`)
) ENGINE=InnoDB AUTO_INCREMENT=1360 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_uca1400_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `proteger_facturas_emitidas` BEFORE UPDATE ON `facturas` FOR EACH ROW BEGIN
  
  IF OLD.estado = 'emitida' THEN
    IF NEW.subtotal         <> OLD.subtotal
       OR NEW.impuesto_total <> OLD.impuesto_total
       OR NEW.total         <> OLD.total
       OR NEW.numero        <> OLD.numero
       OR NEW.serie         <> OLD.serie THEN
       
       SIGNAL SQLSTATE '45000'
         SET MESSAGE_TEXT = 'No se pueden modificar datos económicos de facturas emitidas';
    END IF;
  END IF;
END 
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `facturas_lineas`
--

DROP TABLE IF EXISTS `facturas_lineas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `facturas_lineas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `factura_id` bigint(20) unsigned NOT NULL,
  `linea` smallint(5) unsigned NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `impuesto_percent` decimal(5,2) NOT NULL,
  `total_base` decimal(10,2) NOT NULL,
  `total_impuesto` decimal(10,2) NOT NULL,
  `total_linea` decimal(10,2) NOT NULL,
  `reserva_id` bigint(20) unsigned DEFAULT NULL,
  `reserva_servicio_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_factura` (`factura_id`),
  KEY `idx_reserva` (`reserva_id`),
  KEY `idx_reserva_servicio` (`reserva_servicio_id`)
) ENGINE=InnoDB AUTO_INCREMENT=880 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `facturas_logs`
--

DROP TABLE IF EXISTS `facturas_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `facturas_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `factura_id` varchar(55) NOT NULL,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `accion` varchar(50) NOT NULL,
  `detalles_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`detalles_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `hash_anterior` char(64) DEFAULT NULL,
  `hash_actual` char(64) NOT NULL,
  `usuario_uuid` binary(16) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_facturas_logs_usuario` (`usuario_id`),
  KEY `ix_facturas_logs_usuario_uuid` (`usuario_uuid`)
) ENGINE=InnoDB AUTO_INCREMENT=1414 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `facturas_series`
--

DROP TABLE IF EXISTS `facturas_series`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `facturas_series` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo_serie` varchar(55) NOT NULL,
  `siguiente_numero` int(10) unsigned NOT NULL DEFAULT 5300,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_facturas_series_codigo` (`codigo_serie`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `formulario_contacto`
--

DROP TABLE IF EXISTS `formulario_contacto`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `formulario_contacto` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `telefono` varchar(30) NOT NULL,
  `email` varchar(150) NOT NULL,
  `mensaje` text DEFAULT NULL,
  `acepta_privacidad` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pagos`
--

DROP TABLE IF EXISTS `pagos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reserva_id` bigint(20) unsigned NOT NULL,
  `factura_id` bigint(20) unsigned DEFAULT NULL,
  `fecha` datetime NOT NULL,
  `metodo` varchar(50) NOT NULL,
  `importe` decimal(10,2) NOT NULL,
  `estado` enum('pendiente','confirmado','fallido','devuelto') NOT NULL DEFAULT 'pendiente',
  `pasarela` varchar(50) NOT NULL DEFAULT 'REDSYS',
  `pedido_pasarela` varchar(50) DEFAULT NULL,
  `codigo_autorizacion` varchar(50) DEFAULT NULL,
  `id_transaccion` varchar(100) DEFAULT NULL,
  `raw_respuesta` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reserva_id` (`reserva_id`),
  UNIQUE KEY `factura_id` (`factura_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1177 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `parking_reservas`
--

DROP TABLE IF EXISTS `parking_reservas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parking_reservas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_uuid` binary(16) NOT NULL,
  `localizador` varchar(50) NOT NULL,
  `estado` enum('pendiente','procesando_pago','pago_oficina','pagada','cancelada','anual') NOT NULL DEFAULT 'pendiente',
  `estado_vehiculo` enum('pendiente_entrada','dentro','salido') NOT NULL DEFAULT 'pendiente_entrada',
  `fecha_reserva` datetime NOT NULL,
  `entrada_prevista` datetime NOT NULL,
  `salida_prevista` datetime NOT NULL,
  `subtotal_calculado` decimal(10,2) DEFAULT NULL,
  `iva_calculado` decimal(10,2) DEFAULT NULL,
  `total_calculado` decimal(10,2) DEFAULT NULL,
  `vehiculo` varchar(100) DEFAULT NULL,
  `matricula` varchar(20) DEFAULT NULL,
  `personas` tinyint(3) unsigned DEFAULT NULL,
  `tipo` varchar(50) DEFAULT NULL,
  `vuelo` varchar(30) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `canal` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_parking_reservas_usuario_uuid` (`usuario_uuid`)
) ENGINE=InnoDB AUTO_INCREMENT=7173 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `parking_reservas_servicios`
--

DROP TABLE IF EXISTS `parking_reservas_servicios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parking_reservas_servicios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reserva_id` bigint(20) unsigned NOT NULL,
  `servicio_id` tinyint(3) unsigned NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `cantidad` decimal(10,2) NOT NULL DEFAULT 1.00,
  `precio_unitario` decimal(10,2) NOT NULL,
  `impuesto_percent` decimal(5,2) NOT NULL,
  `total_base` decimal(10,2) NOT NULL,
  `total_impuesto` decimal(10,2) NOT NULL,
  `total_linea` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_reserva` (`reserva_id`),
  KEY `idx_servicio` (`servicio_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1303 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `parking_servicios_catalogo`
--

DROP TABLE IF EXISTS `parking_servicios_catalogo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parking_servicios_catalogo` (
  `id` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `tipo` enum('parking','extra','seguro') NOT NULL DEFAULT 'extra',
  `iva_percent` decimal(5,2) NOT NULL DEFAULT 21.00,
  `precio_base` decimal(10,2) DEFAULT NULL,
  `dias_incluidos` int(11) DEFAULT NULL,
  `min_con_iva` decimal(10,2) DEFAULT NULL,
  `extra_dia_con_iva` decimal(10,2) DEFAULT NULL,
  `modo_precio` enum('FIJO','PORCENTAJE_CONDICIONAL') NOT NULL DEFAULT 'FIJO',
  `seg_base` enum('TOTAL_CON_IVA') NOT NULL DEFAULT 'TOTAL_CON_IVA',
  `seg_umbral_con_iva` decimal(10,2) DEFAULT NULL,
  `seg_min_con_iva` decimal(10,2) DEFAULT NULL,
  `seg_factor` decimal(6,4) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `reservas_notificaciones`
--

DROP TABLE IF EXISTS `reservas_notificaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservas_notificaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reserva_id` int(11) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `estado` varchar(20) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `payload_json` longtext DEFAULT NULL,
  `error_text` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_reserva_tipo` (`reserva_id`,`tipo`)
) ENGINE=InnoDB AUTO_INCREMENT=80 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sociedades_emisoras`
--

DROP TABLE IF EXISTS `sociedades_emisoras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sociedades_emisoras` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `nombre_legal` varchar(255) NOT NULL,
  `nif` varchar(20) NOT NULL,
  `direccion` varchar(255) NOT NULL,
  `cp` varchar(10) NOT NULL,
  `ciudad` varchar(100) NOT NULL,
  `pais` varchar(100) NOT NULL DEFAULT 'ES',
  `email` varchar(150) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `valido_desde` date NOT NULL,
  `valido_hasta` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_soc_emisora_codigo` (`codigo`),
  UNIQUE KEY `uq_soc_emisora_nif` (`nif`),
  KEY `idx_soc_emisora_vigencia` (`valido_desde`,`valido_hasta`,`activo`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `uuid` binary(16) NOT NULL,
  `email` varchar(255) NOT NULL,
  `estado` enum('pendiente','activo','bloqueado','eliminado') NOT NULL DEFAULT 'pendiente',
  `password` text DEFAULT NULL,
  `tipo_rol` enum('cliente','cliente_anual','admin','trabajador') NOT NULL DEFAULT 'cliente',
  `locale` enum('ca','es','fr','en','it') NOT NULL DEFAULT 'es',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuarios_abonos`
--

DROP TABLE IF EXISTS `usuarios_abonos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios_abonos` (
  `id` binary(16) NOT NULL,
  `usuario_uuid` binary(16) NOT NULL,
  `estado` enum('activo','caducado','cancelado','suspendido') NOT NULL DEFAULT 'activo',
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `limite_reservas` int(2) NOT NULL DEFAULT 10,
  `vehiculo` varchar(100) DEFAULT NULL,
  `matricula` varchar(20) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_usuario_uuid` (`usuario_uuid`),
  KEY `idx_matricula` (`matricula`),
  KEY `idx_estado` (`estado`),
  KEY `idx_fecha_fin` (`fecha_fin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuarios_perfil`
--

DROP TABLE IF EXISTS `usuarios_perfil`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios_perfil` (
  `usuario_uuid` binary(16) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `telefono` varchar(255) DEFAULT NULL,
  `empresa` varchar(255) DEFAULT NULL,
  `nif` varchar(255) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `ciudad` varchar(100) DEFAULT NULL,
  `codigo_postal` varchar(10) DEFAULT NULL,
  `pais` varchar(20) DEFAULT 'ES',
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`usuario_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuarios_tokens`
--

DROP TABLE IF EXISTS `usuarios_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios_tokens` (
  `id` int(5) NOT NULL AUTO_INCREMENT,
  `userId` int(11) NOT NULL,
  `token` mediumtext NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-11-26 15:56:30
