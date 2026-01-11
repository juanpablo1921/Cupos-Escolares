-- =====================================================
-- SCRIPT DE INSTALACIÓN DE BASE DE DATOS
-- SISTEMA DE MATRÍCULAS SINCELEJO
-- =====================================================

-- Configuración inicial
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- Configurar charset
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- =====================================================
-- CREAR BASE DE DATOS
-- =====================================================
CREATE DATABASE IF NOT EXISTS `matriculas_sincelejo` 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `matriculas_sincelejo`;

-- =====================================================
-- TABLA: usuarios
-- =====================================================
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `rol` enum('admin_colegio','admin_secretaria','visitante') NOT NULL,
  `colegio_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `colegio_id` (`colegio_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: colegios
-- =====================================================
DROP TABLE IF EXISTS `colegios`;
CREATE TABLE `colegios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `tipo` enum('publico','privado') NOT NULL,
  `direccion` text NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `zona` varchar(50) DEFAULT NULL,
  `jornada` enum('mañana','tarde','completa') NOT NULL,
  `calendario` enum('A','B') NOT NULL,
  `niveles_educativos` json DEFAULT NULL,
  `descripcion` text,
  `imagen` varchar(255) DEFAULT NULL,
  `destacado` tinyint(1) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: cupos
-- =====================================================
DROP TABLE IF EXISTS `cupos`;
CREATE TABLE `cupos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `colegio_id` int(11) NOT NULL,
  `grado` varchar(20) NOT NULL,
  `cupos_disponibles` int(11) DEFAULT 0,
  `cupos_ocupados` int(11) DEFAULT 0,
  `cupos_total` int(11) DEFAULT 0,
  `fecha_actualizacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `colegio_id` (`colegio_id`),
  CONSTRAINT `fk_cupos_colegio` FOREIGN KEY (`colegio_id`) REFERENCES `colegios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: preinscripciones
-- =====================================================
DROP TABLE IF EXISTS `preinscripciones`;
CREATE TABLE `preinscripciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_estudiante` varchar(200) NOT NULL,
  `documento_estudiante` varchar(20) NOT NULL,
  `colegio_id` int(11) NOT NULL,
  `grado` varchar(20) NOT NULL,
  `nombre_acudiente` varchar(200) NOT NULL,
  `telefono_acudiente` varchar(20) NOT NULL,
  `email_acudiente` varchar(100) NOT NULL,
  `direccion` text NOT NULL,
  `documentos` json DEFAULT NULL,
  `observaciones` text,
  `estado` enum('pendiente','aprobada','rechazada') DEFAULT 'pendiente',
  `razon_rechazo` text DEFAULT NULL,
  `fecha_solicitud` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_revision` timestamp NULL DEFAULT NULL,
  `admin_revisor_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `colegio_id` (`colegio_id`),
  KEY `admin_revisor_id` (`admin_revisor_id`),
  CONSTRAINT `fk_preinscripciones_colegio` FOREIGN KEY (`colegio_id`) REFERENCES `colegios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_preinscripciones_admin` FOREIGN KEY (`admin_revisor_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: calificaciones
-- =====================================================
DROP TABLE IF EXISTS `calificaciones`;
CREATE TABLE `calificaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `colegio_id` int(11) NOT NULL,
  `nombre_usuario` varchar(100) NOT NULL,
  `calificacion` int(11) NOT NULL CHECK (`calificacion` >= 1 AND `calificacion` <= 5),
  `comentario` text,
  `fecha_calificacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `colegio_id` (`colegio_id`),
  CONSTRAINT `fk_calificaciones_colegio` FOREIGN KEY (`colegio_id`) REFERENCES `colegios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: password_resets
-- =====================================================
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `token` varchar(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `email` (`email`),
  KEY `expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLA: opiniones (tabla adicional para comentarios)
-- =====================================================
DROP TABLE IF EXISTS `opiniones`;
CREATE TABLE `opiniones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `colegio_id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `calificacion` int(11) NOT NULL,
  `comentario` text,
  `fecha` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `colegio_id` (`colegio_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `fk_opiniones_colegio` FOREIGN KEY (`colegio_id`) REFERENCES `colegios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_opiniones_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- INSERTAR DATOS INICIALES
-- =====================================================

-- Insertar usuario administrador principal
INSERT INTO `usuarios` (`username`, `password`, `email`, `nombre`, `rol`, `activo`) VALUES
('admin_secretaria', '$2y$10$CFTLj8TZH1kfOeXblFzhOOoNCxh6mjX.8BFS0sKyVS6F85OkYCj5W', 'admin@sincelejo.edu.co', 'Administrador Secretaría', 'admin_secretaria', 1);

-- Insertar colegios de ejemplo
INSERT INTO `colegios` (`nombre`, `tipo`, `direccion`, `telefono`, `email`, `zona`, `jornada`, `calendario`, `niveles_educativos`, `descripcion`, `destacado`, `activo`) VALUES
('Institución Educativa Normal Superior de Sincelejo', 'publico', 'Calle 15 # 23-45, Centro', '(605) 123-4567', 'contacto@normal.edu.co', 'centro', 'completa', 'A', '["preescolar", "primaria", "secundaria", "media"]', 'Institución pública con más de 50 años de experiencia educativa', 1, 1),
('Colegio San José de Sincelejo', 'privado', 'Carrera 25 # 12-34, Norte', '(605) 234-5678', 'info@sanjose.edu.co', 'norte', 'mañana', 'B', '["preescolar", "primaria", "secundaria"]', 'Colegio privado con enfoque en valores cristianos', 1, 1),
('Institución Educativa Técnica Comercial', 'publico', 'Calle 30 # 45-67, Sur', '(605) 345-6789', 'contacto@tecnica.edu.co', 'sur', 'tarde', 'A', '["secundaria", "media"]', 'Institución técnica con especialidades comerciales', 0, 1),
('Colegio Bilingüe San Martín', 'privado', 'Carrera 40 # 67-89, Este', '(605) 456-7890', 'info@sanmartin.edu.co', 'este', 'completa', 'B', '["preescolar", "primaria", "secundaria", "media"]', 'Colegio bilingüe con programa internacional', 0, 1),
('Institución Educativa San Francisco', 'publico', 'Calle 50 # 89-12, Oeste', '(605) 567-8901', 'contacto@sanfrancisco.edu.co', 'oeste', 'mañana', 'A', '["preescolar", "primaria", "secundaria"]', 'Institución pública con enfoque en ciencias', 1, 1);

-- Insertar cupos de ejemplo
INSERT INTO `cupos` (`colegio_id`, `grado`, `cupos_disponibles`, `cupos_ocupados`, `cupos_total`) VALUES
(1, 'Transición', 10, 5, 15),
(1, '1', 8, 12, 20),
(1, '2', 7, 26, 33),
(1, '3', 17, 9, 26),
(1, '4', 29, 8, 37),
(1, '5', 15, 20, 35),
(2, 'Transición', 32, 6, 38),
(2, '1', 25, 15, 40),
(2, '2', 20, 8, 28),
(2, '3', 22, 16, 38),
(2, '4', 20, 7, 27),
(2, '5', 18, 12, 30);

-- Insertar calificaciones de ejemplo
INSERT INTO `calificaciones` (`colegio_id`, `nombre_usuario`, `calificacion`, `comentario`) VALUES
(1, 'María González', 4, 'Excelente institución, muy recomendada'),
(1, 'Juan Pérez', 5, 'Buen nivel académico y buenos profesores'),
(1, 'Ana Rodríguez', 4, 'Instalaciones adecuadas y personal amable'),
(2, 'Carlos López', 4, 'Muy satisfecho con la educación de mi hijo'),
(2, 'Laura Martínez', 5, 'Recomiendo esta institución'),
(2, 'María González', 4, 'Excelente institución, muy recomendada');

-- Insertar preinscripciones de ejemplo
INSERT INTO `preinscripciones` (`nombre_estudiante`, `documento_estudiante`, `colegio_id`, `grado`, `nombre_acudiente`, `telefono_acudiente`, `email_acudiente`, `direccion`, `estado`, `observaciones`) VALUES
('Sofía García', '12345678', 1, 'Transición', 'Carlos García', '3001234567', 'carlos@email.com', 'Calle 100 # 48-46, Sincelejo', 'pendiente', 'Preinscripción de ejemplo'),
('Diego Morales', '23456789', 2, '1', 'Ana Morales', '3002345678', 'ana@email.com', 'Calle 32 # 86-9, Sincelejo', 'aprobada', 'Preinscripción de ejemplo'),
('Valentina Ruiz', '34567890', 1, '2', 'Luis Ruiz', '3003456789', 'luis@email.com', 'Calle 50 # 12-34, Sincelejo', 'pendiente', 'Preinscripción de ejemplo');

-- =====================================================
-- FINALIZAR TRANSACCIÓN
-- =====================================================
COMMIT;

-- Restaurar configuración
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- =====================================================
-- MENSAJE DE ÉXITO
-- =====================================================
SELECT 'Base de datos instalada correctamente' AS mensaje;


