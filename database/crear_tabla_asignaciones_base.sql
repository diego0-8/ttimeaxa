-- Crear tabla para asignaciones de asesores a bases de datos
CREATE TABLE IF NOT EXISTS asignaciones_base (
    id INT AUTO_INCREMENT PRIMARY KEY,
    base_id VARCHAR(50) NOT NULL,
    asesor_cedula VARCHAR(20) NOT NULL,
    fecha_asignacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('activa', 'inactiva') DEFAULT 'activa',
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_base_id (base_id),
    INDEX idx_asesor_cedula (asesor_cedula),
    INDEX idx_estado (estado),
    UNIQUE KEY unique_asignacion (base_id, asesor_cedula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
