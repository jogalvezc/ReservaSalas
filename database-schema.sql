-- ============================================
-- SCRIPT DE CREACIÓN DE BASE DE DATOS
-- Sistema de Reserva de Salas
-- ============================================

-- Crear base de datos si no existe
CREATE DATABASE IF NOT EXISTS reserva_salas
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE reserva_salas;

-- ============================================
-- TABLA: usuarios
-- ============================================
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'usuario') DEFAULT 'usuario',
    activo TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: salas
-- ============================================
CREATE TABLE IF NOT EXISTS salas (
    id_sala INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL UNIQUE,
    capacidad INT NOT NULL DEFAULT 10,
    activa TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLA: reservas
-- ============================================
CREATE TABLE IF NOT EXISTS reservas (
    id_reserva INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_sala INT NOT NULL,
    fecha DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    -- Claves foráneas
    CONSTRAINT fk_reserva_usuario 
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    CONSTRAINT fk_reserva_sala 
        FOREIGN KEY (id_sala) REFERENCES salas(id_sala)
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    -- Índices para mejor rendimiento
    INDEX idx_reserva_fecha (fecha),
    INDEX idx_reserva_sala_fecha (id_sala, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- DATOS DE PRUEBA: usuarios
-- ============================================
INSERT INTO usuarios (username, password_hash, rol, activo) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('usuario1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'usuario', 1),
('usuario2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'usuario', 1);
-- Nota: El password_hash es el hash de "password" usando bcrypt

-- ============================================
-- DATOS DE PRUEBA: salas
-- ============================================
INSERT INTO salas (nombre, capacidad, activa) VALUES
('Sala de Juntas A', 20, 1),
('Sala de Conferencias B', 50, 1),
('Sala de Reuniones C', 10, 1),
('Sala de Capacitación D', 30, 1),
('Sala Ejecutiva E', 8, 1);

-- ============================================
-- DATOS DE PRUEBA: reservas
-- ============================================
INSERT INTO reservas (id_usuario, id_sala, fecha, hora_inicio, hora_fin) VALUES
(1, 1, CURDATE(), '09:00:00', '10:00:00'),
(2, 2, CURDATE(), '10:00:00', '12:00:00'),
(1, 3, CURDATE(), '14:00:00', '15:30:00'),
(3, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', '11:00:00'),
(2, 4, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '13:00:00', '14:00:00'),
(1, 5, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', '11:00:00');

-- ============================================
-- VERIFICACIÓN
-- ============================================
SELECT 'Tablas creadas:' AS Mensaje;
SHOW TABLES;

SELECT 'Usuarios insertados:' AS Mensaje, COUNT(*) AS Total FROM usuarios;
SELECT 'Salas insertadas:' AS Mensaje, COUNT(*) AS Total FROM salas;
SELECT 'Reservas insertadas:' AS Mensaje, COUNT(*) AS Total FROM reservas;

