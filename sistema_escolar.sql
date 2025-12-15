-- MySQL dump 10.13  Distrib 8.0.42, for Win64 (x86_64)
--
-- Host: localhost    Database: sistema_escolar
-- ------------------------------------------------------
-- Server version	8.0.44

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `alumno_matriculas`
--

DROP TABLE IF EXISTS `alumno_matriculas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumno_matriculas` (
  `id_matricula` int NOT NULL AUTO_INCREMENT,
  `dni_alumno` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_asignacion_docente` int NOT NULL,
  `fecha_matricula` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('activa','inactiva') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activa',
  PRIMARY KEY (`id_matricula`),
  UNIQUE KEY `unique_matricula` (`dni_alumno`,`id_asignacion_docente`),
  KEY `idx_alumno` (`dni_alumno`),
  KEY `idx_asignacion` (`id_asignacion_docente`),
  KEY `idx_estado` (`estado`),
  CONSTRAINT `fk_matricula_alumno` FOREIGN KEY (`dni_alumno`) REFERENCES `alumnos` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_matricula_asignacion` FOREIGN KEY (`id_asignacion_docente`) REFERENCES `docente_cursos` (`id_asignacion_docente`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumno_matriculas`
--

LOCK TABLES `alumno_matriculas` WRITE;
/*!40000 ALTER TABLE `alumno_matriculas` DISABLE KEYS */;
/*!40000 ALTER TABLE `alumno_matriculas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumnos`
--

DROP TABLE IF EXISTS `alumnos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumnos` (
  `dni` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombres` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellidos` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `seccion` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tutor_dni` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`dni`),
  KEY `idx_tutor` (`tutor_dni`),
  KEY `idx_grado_seccion` (`grado`,`seccion`),
  KEY `idx_activo` (`activo`),
  CONSTRAINT `fk_alumnos_tutor` FOREIGN KEY (`tutor_dni`) REFERENCES `usuarios` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumnos`
--

LOCK TABLES `alumnos` WRITE;
/*!40000 ALTER TABLE `alumnos` DISABLE KEYS */;
INSERT INTO `alumnos` VALUES ('18180509','Alejandro','Chavarri Pérez','1er Grado','B',NULL,1,'2025-11-17 02:22:37'),('21323123','Alejandro','Ruiz','1er Grado','A',NULL,1,'2025-11-14 17:35:46'),('48599447','Alejandro','Chavarri Pérez','1ro','A',NULL,1,'2025-11-15 05:50:31'),('62210445','Yarita','Chavarri Pérez','1er Grado','B',NULL,1,'2025-11-12 15:04:41');
/*!40000 ALTER TABLE `alumnos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comunicados`
--

DROP TABLE IF EXISTS `comunicados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comunicados` (
  `id_comunicado` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mensaje` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `destinatarios` enum('todos','docente','tutor') COLLATE utf8mb4_unicode_ci NOT NULL,
  `prioridad` enum('normal','alta','urgente') COLLATE utf8mb4_unicode_ci DEFAULT 'normal',
  `dni_remitente` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_envio` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id_comunicado`),
  KEY `idx_remitente` (`dni_remitente`),
  KEY `idx_destinatarios` (`destinatarios`),
  KEY `idx_prioridad` (`prioridad`),
  KEY `idx_fecha` (`fecha_envio`),
  CONSTRAINT `fk_comunicados_remitente` FOREIGN KEY (`dni_remitente`) REFERENCES `usuarios` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comunicados`
--

LOCK TABLES `comunicados` WRITE;
/*!40000 ALTER TABLE `comunicados` DISABLE KEYS */;
/*!40000 ALTER TABLE `comunicados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comunicados_leidos`
--

DROP TABLE IF EXISTS `comunicados_leidos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comunicados_leidos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_comunicado` int NOT NULL,
  `dni_usuario` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_lectura` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_lectura` (`id_comunicado`,`dni_usuario`),
  KEY `idx_comunicado` (`id_comunicado`),
  KEY `idx_usuario` (`dni_usuario`),
  CONSTRAINT `fk_leidos_comunicado` FOREIGN KEY (`id_comunicado`) REFERENCES `comunicados` (`id_comunicado`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_leidos_usuario` FOREIGN KEY (`dni_usuario`) REFERENCES `usuarios` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comunicados_leidos`
--

LOCK TABLES `comunicados_leidos` WRITE;
/*!40000 ALTER TABLE `comunicados_leidos` DISABLE KEYS */;
/*!40000 ALTER TABLE `comunicados_leidos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cursos`
--

DROP TABLE IF EXISTS `cursos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cursos` (
  `id_curso` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `creditos` int NOT NULL DEFAULT '1',
  `activo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_curso`),
  UNIQUE KEY `nombre_unique` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cursos`
--

LOCK TABLES `cursos` WRITE;
/*!40000 ALTER TABLE `cursos` DISABLE KEYS */;
INSERT INTO `cursos` VALUES (1,'Inglés',17,1,'2025-11-14 20:26:56'),(2,'Matemática',18,1,'2025-11-14 20:26:56'),(3,'Comunicación',16,1,'2025-11-14 20:26:56'),(4,'CyT',10,1,'2025-11-16 23:26:14');
/*!40000 ALTER TABLE `cursos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `docente_cursos`
--

DROP TABLE IF EXISTS `docente_cursos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `docente_cursos` (
  `id_asignacion_docente` int NOT NULL AUTO_INCREMENT,
  `dni_docente` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_curso` int NOT NULL,
  `año_academico` year NOT NULL,
  `numero_sesiones` int NOT NULL DEFAULT '1',
  `grado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `seccion` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_asignacion_docente`),
  UNIQUE KEY `unique_asignacion` (`dni_docente`,`id_curso`,`año_academico`,`grado`,`seccion`),
  KEY `idx_docente` (`dni_docente`),
  KEY `idx_curso` (`id_curso`),
  KEY `idx_grado_seccion` (`grado`,`seccion`),
  KEY `idx_año` (`año_academico`),
  CONSTRAINT `fk_docente_cursos_curso` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_docente_cursos_docente` FOREIGN KEY (`dni_docente`) REFERENCES `usuarios` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `docente_cursos`
--

LOCK TABLES `docente_cursos` WRITE;
/*!40000 ALTER TABLE `docente_cursos` DISABLE KEYS */;
INSERT INTO `docente_cursos` VALUES (4,'27164731',4,2025,4,'9no','A',1,'2025-11-16 23:26:47'),(5,'27164731',4,2025,4,'9no','B',1,'2025-11-16 23:27:04'),(6,'27166761',4,2025,4,'10mo','B',1,'2025-11-16 23:49:31'),(7,'27155895',2,2025,5,'9no','A',1,'2025-11-16 23:50:46'),(8,'27155895',2,2025,5,'9no','B',1,'2025-11-16 23:51:04');
/*!40000 ALTER TABLE `docente_cursos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `horarios`
--

DROP TABLE IF EXISTS `horarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `horarios` (
  `id_horario` int NOT NULL AUTO_INCREMENT,
  `tipo` enum('clases','atencion_padres','general') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titulo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ruta_imagen` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `grado` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seccion` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dni_docente` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `año_academico` year NOT NULL,
  `activo` tinyint(1) DEFAULT '1',
  `fecha_subida` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `dni_director` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_horario`),
  KEY `idx_grado_seccion` (`grado`,`seccion`),
  KEY `idx_docente` (`dni_docente`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_año` (`año_academico`),
  KEY `dni_director` (`dni_director`),
  CONSTRAINT `horarios_ibfk_1` FOREIGN KEY (`dni_director`) REFERENCES `usuarios` (`dni`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `horarios_ibfk_2` FOREIGN KEY (`dni_docente`) REFERENCES `usuarios` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `horarios`
--

LOCK TABLES `horarios` WRITE;
/*!40000 ALTER TABLE `horarios` DISABLE KEYS */;
/*!40000 ALTER TABLE `horarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs_sesiones`
--

DROP TABLE IF EXISTS `logs_sesiones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs_sesiones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `sesion_id` int DEFAULT NULL,
  `usuario_dni` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `accion` enum('LOGIN','LOGOUT','TIMEOUT','FORCED_LOGOUT','EXPIRED','SESSION_HIJACK') COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_hora` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `token_sesion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `detalles` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sesion` (`sesion_id`),
  KEY `idx_usuario` (`usuario_dni`),
  KEY `idx_accion` (`accion`),
  KEY `idx_fecha` (`fecha_hora`),
  CONSTRAINT `fk_logs_sesion` FOREIGN KEY (`sesion_id`) REFERENCES `sesiones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_logs_usuario` FOREIGN KEY (`usuario_dni`) REFERENCES `usuarios` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=135 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs_sesiones`
--

LOCK TABLES `logs_sesiones` WRITE;
/*!40000 ALTER TABLE `logs_sesiones` DISABLE KEYS */;
INSERT INTO `logs_sesiones` VALUES (91,NULL,'73368979','LOGIN','2025-11-15 02:26:53','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36','a6718b0aae5dba02985e2bf9faf5aa7a6d8f8a23ae0b9fbb9e4fdc18eecafbaf','{\"mensaje\": \"Inicio de sesión exitoso - IP: ::1\"}'),(92,NULL,'73368979','LOGOUT','2025-11-15 02:31:56','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36','a6718b0aae5dba02985e2bf9faf5aa7a6d8f8a23ae0b9fbb9e4fdc18eecafbaf','{\"mensaje\": \"Cierre de sesión manual\"}');
/*!40000 ALTER TABLE `logs_sesiones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notas`
--

DROP TABLE IF EXISTS `notas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notas` (
  `id_nota` int NOT NULL AUTO_INCREMENT,
  `dni_alumno` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_curso` int NOT NULL,
  `numero_sesion` int NOT NULL,
  `valor_nota` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_nota`),
  UNIQUE KEY `unique_nota` (`dni_alumno`,`id_curso`,`numero_sesion`),
  KEY `idx_alumno` (`dni_alumno`),
  KEY `idx_curso` (`id_curso`),
  KEY `idx_sesion` (`numero_sesion`),
  CONSTRAINT `fk_notas_alumno` FOREIGN KEY (`dni_alumno`) REFERENCES `alumnos` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notas_curso` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `notas_chk_valor_letra` CHECK (((`valor_nota` in (_utf8mb4'AD',_utf8mb4'A',_utf8mb4'B',_utf8mb4'C')) or (`valor_nota` is null)))
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notas`
--

LOCK TABLES `notas` WRITE;
/*!40000 ALTER TABLE `notas` DISABLE KEYS */;
/*!40000 ALTER TABLE `notas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_attempts`
--

DROP TABLE IF EXISTS `password_reset_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_attempts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `successful` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_time` (`email`,`created_at`),
  KEY `idx_ip_time` (`ip_address`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_attempts`
--

LOCK TABLES `password_reset_attempts` WRITE;
/*!40000 ALTER TABLE `password_reset_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_unique` (`token`),
  KEY `idx_token` (`token`),
  KEY `idx_email` (`email`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sesiones`
--

DROP TABLE IF EXISTS `sesiones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sesiones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_dni` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_sesion` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_inicio` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ultimo_acceso` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `activa` tinyint(1) DEFAULT '1',
  `fecha_cierre` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_unique` (`token_sesion`),
  KEY `idx_usuario` (`usuario_dni`),
  KEY `idx_token` (`token_sesion`),
  KEY `idx_activa` (`activa`),
  CONSTRAINT `fk_sesiones_usuario` FOREIGN KEY (`usuario_dni`) REFERENCES `usuarios` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=116 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sesiones`
--

LOCK TABLES `sesiones` WRITE;
/*!40000 ALTER TABLE `sesiones` DISABLE KEYS */;
/*!40000 ALTER TABLE `sesiones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `solicitudes_modificacion`
--

DROP TABLE IF EXISTS `solicitudes_modificacion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitudes_modificacion` (
  `id_solicitud` int NOT NULL AUTO_INCREMENT,
  `dni_docente` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dni_alumno` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_nota` int NOT NULL,
  `numero_sesion` int NOT NULL,
  `valor_anterior` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valor_nuevo` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `motivo` text COLLATE utf8mb4_unicode_ci,
  `estado` enum('PENDIENTE','APROBADA','RECHAZADA') COLLATE utf8mb4_unicode_ci DEFAULT 'PENDIENTE',
  `dni_director` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comentario_director` text COLLATE utf8mb4_unicode_ci,
  `fecha_solicitud` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_respuesta` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_solicitud`),
  KEY `idx_docente` (`dni_docente`),
  KEY `idx_alumno` (`dni_alumno`),
  KEY `idx_nota` (`id_nota`),
  KEY `idx_director` (`dni_director`),
  KEY `idx_estado` (`estado`),
  CONSTRAINT `fk_solicitud_alumno` FOREIGN KEY (`dni_alumno`) REFERENCES `alumnos` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitud_director` FOREIGN KEY (`dni_director`) REFERENCES `usuarios` (`dni`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitud_docente` FOREIGN KEY (`dni_docente`) REFERENCES `usuarios` (`dni`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_solicitud_nota` FOREIGN KEY (`id_nota`) REFERENCES `notas` (`id_nota`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solicitudes_modificacion`
--

LOCK TABLES `solicitudes_modificacion` WRITE;
/*!40000 ALTER TABLE `solicitudes_modificacion` DISABLE KEYS */;
/*!40000 ALTER TABLE `solicitudes_modificacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `dni` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rol` enum('director','docente','tutor') COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`dni`),
  UNIQUE KEY `correo_unique` (`correo`),
  KEY `idx_rol` (`rol`),
  KEY `idx_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES ('12345678','director1','apellidoss','director@colegio.com','$2y$10$fjA9AeZuhFQT3ke4zoO2ou/o34a7jf00sQFnRrcgN1AzV4jA6wLTW','director',1,'2025-11-16 23:47:59'),('16716459','Vilma','Fernandez Santa Cruz','vilmafernande44@gmail.com','$2y$10$0FUNNwFSZP8.y7mmimfmneinaylEF2gjV91ZDgDv7S.xd4uqry9ra','docente',1,'2025-11-16 22:13:00'),('19260934','Oscar Noe','Muñoz Huaman ','Oscar23mu@hotmail.com','$2y$10$dXK4d88q.keNSXleA4OsPuL0CB/KFYLlb73pu.nZtyhgo.UsvHBVa','docente',1,'2025-11-16 22:30:05'),('26608899','Pedro César','Terán Malca','Cemaedpelu@hotmail.com','$2y$10$gTfvuQK0LxLaDhTRJAAooeKPvP4BhTwoqPznF31n6q7hEA5p612Um','docente',1,'2025-11-16 23:22:39'),('26636196','María Luisa','Zamora Figueroa','maluzasi@hotmail.com','$2y$10$pSMOxyYZcv8iLppiX8dMb.TWzLQsV4MkgovLV1fjXj2Nouc7ZDbca','docente',1,'2025-11-16 23:21:32'),('26663462','Rosa Elvira','Culqui Terrones ','rosa_culqui@hotmail.com','$2y$10$RMPfdsbNbONUjiOuUc8urOCYbNVdtQHRO23Y0EZbATxm1qTqzYtnm','docente',1,'2025-11-16 22:01:41'),('27155895',' Carlos Alfonso','Tintinapon Revilla','carlusotinti@gmail.com','$2y$10$kOsPBoqDNYVyXLA0ZTCszehqqhPdF.ri1ggOU8QxE8mdHMo3c9fWK','docente',1,'2025-11-16 22:33:14'),('27164304','Victor Manuel','Merino Rámirez ','manuel_merinora@hotmail.com','$2y$10$G/eBAyYobmPeHGntXTCm9.pmv9F86gtVKkJDCKNRjVE9QKi2WEpNO','docente',1,'2025-11-16 22:27:34'),('27164654',' César Augusto','Mostacero Alva','mostaceroalvacesaraugusto@gmail.com','$2y$10$TKIVk87HqkoAd.yDnotxJeF3oZodbXz6mweTQL8lkuIorSZJFBv8y','docente',1,'2025-11-16 22:26:20'),('27164731',' Italo Francisco','Barrantes Vásquez','italobarrantesvasquez@gmail.com','$2y$10$pFtq8ph.wQgwHov4OxyAVOcwuHz2sbJS1b2oL4Jt1XGx54Zp5aggO','docente',1,'2025-11-16 23:29:36'),('27166761',' Francisco Javier','Medina Chávez','fjm-22@hotmail.com','$2y$10$UumViCZXO4lbvhaHBB4WlO/M7uRYcJKHFIeAXvklQIawZHfx6ySsy','docente',1,'2025-11-16 22:21:54'),('27168450','José Luis','Díaz Díaz','joluisdiazluis@gmail.com','$2y$10$rUgCfentIkCQatqPsPYT5u8amg3xLYLGowTUAzHLUxPOgMNlqlb4.','docente',1,'2025-11-16 22:09:26'),('42457728','  Raphael Alexander','Lertora León','alexlertoraleon@gmail.com','$2y$10$sMzEAU9K2y7sRUzxI4oomu0/g2p5ShESN7j90FZ9y/BZvRpwDw/Im','docente',1,'2025-11-16 22:15:42'),('45459570','Flor Yessenia','Lizana López','lizanaflor@gmail.com','$2y$10$PtGsIsAoL7wNkam4ztYn9O46jgp7/WbGtl/y1eBdwwwTTfXTc6iWe','docente',1,'2025-11-16 22:19:46'),('45629709','Víctor Alexander','Alcántara Ortíz','victor_alex9711@hotmail.com','$2y$10$IKjp7FEREuifMhEFv3s13esw6YbP.zZaX3DSIl91pSUxBDLiqHlJa','docente',1,'2025-11-16 21:48:30'),('48242311','Katty','Vasquez Angulo','kavas_994@hotmail.com','$2y$10$4DlkNo/4cqiGMHhcJCadkO0feqgbXXnAPx7VF6v/qGiwUCCcKNPeu','docente',1,'2025-11-16 23:20:15'),('72946534','Roxany','Cholan Padilla','cholanpadillaroxany@gmail.com','$2y$10$.EmFmmghv7pO7xOvvAnad.TfDYQGiuspcTZhyNB7C6XMIJKb5ME7u','docente',1,'2025-11-16 21:59:54'),('73368979','Jhordan','Becerra ','Jhordanbecerraortiz@gmail.com','$2y$10$MOY.CyJShm9iWEda9tHGi.iAjrUkmy2KsbKVkEnPw3KMgjwR1SDt.','docente',1,'2025-11-15 02:26:53'),('74065229','Tania','Vargas Mend','tania_liz_176@hotmail.com','$2y$10$E3s97dMBHfMn/mCpNJMVaOZ0Mz5/miyH0Ql//zo8ne7UEK7LdEKc.','docente',1,'2025-11-16 22:34:26'),('75094161','Segundo Amado','Condor Calla','segundoconor@gmail.com','$2y$10$4guGPXeBXpbaLs2Nb1Sxc.xO0aZRQTL1xBFn7salxCSgpFxP94HHa','docente',1,'2025-11-16 23:23:54'),('76210289','Dennis Leyvis','Moran Mimbela ','dn.moran23@gmail.com','$2y$10$CMipURwp.hhe0e3uE7NKvecDeCJ8LnC6CTLWd0FMOKwazMCc6Fz.a','docente',1,'2025-11-16 22:29:07'),('80551817','Edwin Gonzalo','Alva Díaz ','edwin_alva_77@hotmail.com','$2y$10$IuEoXH3FgwPi.3ywRUK5LumMuFDEgY0RKNwGMNKhh0XfG731zTkWa','docente',1,'2025-11-16 21:49:48'),('98594098','María Marlene','Tirado Arribasplata ','tiradomarlene74@gmail.com','$2y$10$gF7Sp75wKl/1qgvyvKwfT.NlUP/MaU2qBLKQGpo9X/koM997lyav.','docente',1,'2025-11-16 22:31:25');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `vista_alumnos_completa`
--

DROP TABLE IF EXISTS `vista_alumnos_completa`;
/*!50001 DROP VIEW IF EXISTS `vista_alumnos_completa`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `vista_alumnos_completa` AS SELECT 
 1 AS `dni`,
 1 AS `nombres`,
 1 AS `apellidos`,
 1 AS `grado`,
 1 AS `seccion`,
 1 AS `nombre_tutor`,
 1 AS `correo_tutor`,
 1 AS `dni_tutor`,
 1 AS `activo`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `vista_cursos_docentes`
--

DROP TABLE IF EXISTS `vista_cursos_docentes`;
/*!50001 DROP VIEW IF EXISTS `vista_cursos_docentes`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `vista_cursos_docentes` AS SELECT 
 1 AS `id_asignacion_docente`,
 1 AS `curso`,
 1 AS `creditos`,
 1 AS `docente`,
 1 AS `grado`,
 1 AS `seccion`,
 1 AS `año_academico`,
 1 AS `numero_sesiones`,
 1 AS `activo`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `vista_matriculas_completas`
--

DROP TABLE IF EXISTS `vista_matriculas_completas`;
/*!50001 DROP VIEW IF EXISTS `vista_matriculas_completas`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `vista_matriculas_completas` AS SELECT 
 1 AS `id_matricula`,
 1 AS `alumno`,
 1 AS `dni_alumno`,
 1 AS `curso`,
 1 AS `docente`,
 1 AS `grado`,
 1 AS `seccion`,
 1 AS `fecha_matricula`,
 1 AS `estado`*/;
SET character_set_client = @saved_cs_client;

--
-- Final view structure for view `vista_alumnos_completa`
--

/*!50001 DROP VIEW IF EXISTS `vista_alumnos_completa`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vista_alumnos_completa` AS select `a`.`dni` AS `dni`,`a`.`nombres` AS `nombres`,`a`.`apellidos` AS `apellidos`,`a`.`grado` AS `grado`,`a`.`seccion` AS `seccion`,concat(`u`.`nombre`,' ',`u`.`apellido`) AS `nombre_tutor`,`u`.`correo` AS `correo_tutor`,`u`.`dni` AS `dni_tutor`,`a`.`activo` AS `activo` from (`alumnos` `a` left join `usuarios` `u` on((`a`.`tutor_dni` = `u`.`dni`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vista_cursos_docentes`
--

/*!50001 DROP VIEW IF EXISTS `vista_cursos_docentes`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vista_cursos_docentes` AS select `dc`.`id_asignacion_docente` AS `id_asignacion_docente`,`c`.`nombre` AS `curso`,`c`.`creditos` AS `creditos`,concat(`u`.`nombre`,' ',`u`.`apellido`) AS `docente`,`dc`.`grado` AS `grado`,`dc`.`seccion` AS `seccion`,`dc`.`año_academico` AS `año_academico`,`dc`.`numero_sesiones` AS `numero_sesiones`,`dc`.`activo` AS `activo` from ((`docente_cursos` `dc` join `cursos` `c` on((`dc`.`id_curso` = `c`.`id_curso`))) join `usuarios` `u` on((`dc`.`dni_docente` = `u`.`dni`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vista_matriculas_completas`
--

/*!50001 DROP VIEW IF EXISTS `vista_matriculas_completas`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vista_matriculas_completas` AS select `am`.`id_matricula` AS `id_matricula`,concat(`al`.`nombres`,' ',`al`.`apellidos`) AS `alumno`,`al`.`dni` AS `dni_alumno`,`c`.`nombre` AS `curso`,concat(`u`.`nombre`,' ',`u`.`apellido`) AS `docente`,`dc`.`grado` AS `grado`,`dc`.`seccion` AS `seccion`,`am`.`fecha_matricula` AS `fecha_matricula`,`am`.`estado` AS `estado` from ((((`alumno_matriculas` `am` join `alumnos` `al` on((`am`.`dni_alumno` = `al`.`dni`))) join `docente_cursos` `dc` on((`am`.`id_asignacion_docente` = `dc`.`id_asignacion_docente`))) join `cursos` `c` on((`dc`.`id_curso` = `c`.`id_curso`))) join `usuarios` `u` on((`dc`.`dni_docente` = `u`.`dni`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-11-16 21:40:51
