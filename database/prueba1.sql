-- Base de datos: prueba1
-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS prueba1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Usar la base de datos
USE prueba1;

-- Crear tabla usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    cedula VARCHAR(20) NOT NULL PRIMARY KEY,
    nombre_completo VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    rol ENUM('administrador', 'coordinador', 'asesor') NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insertar usuario administrador por defecto
-- Contraseña: admin123 (hash generado con password_hash)
INSERT INTO usuarios (cedula, nombre_completo, usuario, contrasena, estado, rol) 
VALUES (
    '12345678', 
    'Administrador del Sistema', 
    'admin', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'activo', 
    'administrador'
) ON DUPLICATE KEY UPDATE cedula=cedula;

-- Crear tabla asignaciones para relacionar asesores con coordinadores
CREATE TABLE IF NOT EXISTS asignaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    asesor_cedula VARCHAR(20) NOT NULL,
    coordinador_cedula VARCHAR(20) NOT NULL,
    fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('activa', 'inactiva') NOT NULL DEFAULT 'activa',
    notas TEXT,
    creado_por VARCHAR(20) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (asesor_cedula) REFERENCES usuarios(cedula) ON DELETE CASCADE,
    FOREIGN KEY (coordinador_cedula) REFERENCES usuarios(cedula) ON DELETE CASCADE,
    FOREIGN KEY (creado_por) REFERENCES usuarios(cedula) ON DELETE CASCADE,
    UNIQUE KEY unique_asignacion_activa (asesor_cedula, estado),
    INDEX idx_asesor (asesor_cedula),
    INDEX idx_coordinador (coordinador_cedula),
    INDEX idx_estado (estado)
);

-- Crear índices para mejorar el rendimiento
CREATE INDEX idx_usuario ON usuarios(usuario);
CREATE INDEX idx_estado ON usuarios(estado);
CREATE INDEX idx_rol ON usuarios(rol);
