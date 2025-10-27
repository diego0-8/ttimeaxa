-- Script para crear tablas necesarias para el dashboard de coordinador
-- Ejecutar este script para agregar las tablas de clientes y tareas

USE prueba1;

-- Crear tabla de clientes
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cedula VARCHAR(20) NOT NULL UNIQUE,
    nombre_completo VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    email VARCHAR(100),
    direccion TEXT,
    estado ENUM('activo', 'inactivo', 'prospecto') NOT NULL DEFAULT 'prospecto',
    asesor_cedula VARCHAR(20),
    coordinador_cedula VARCHAR(20),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    fecha_ultima_gestion TIMESTAMP NULL,
    FOREIGN KEY (asesor_cedula) REFERENCES usuarios(cedula) ON DELETE SET NULL,
    FOREIGN KEY (coordinador_cedula) REFERENCES usuarios(cedula) ON DELETE SET NULL,
    INDEX idx_asesor (asesor_cedula),
    INDEX idx_coordinador (coordinador_cedula),
    INDEX idx_estado (estado),
    INDEX idx_fecha_creacion (fecha_creacion)
);

-- Crear tabla de tareas
CREATE TABLE IF NOT EXISTS tareas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    descripcion TEXT,
    tipo ENUM('llamada', 'visita', 'seguimiento', 'reporte', 'otro') NOT NULL,
    prioridad ENUM('baja', 'media', 'alta', 'urgente') NOT NULL DEFAULT 'media',
    estado ENUM('pendiente', 'en_progreso', 'completada', 'cancelada') NOT NULL DEFAULT 'pendiente',
    asesor_cedula VARCHAR(20),
    coordinador_cedula VARCHAR(20),
    cliente_id INT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_vencimiento TIMESTAMP NULL,
    fecha_completada TIMESTAMP NULL,
    creado_por VARCHAR(20) NOT NULL,
    FOREIGN KEY (asesor_cedula) REFERENCES usuarios(cedula) ON DELETE SET NULL,
    FOREIGN KEY (coordinador_cedula) REFERENCES usuarios(cedula) ON DELETE SET NULL,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
    FOREIGN KEY (creado_por) REFERENCES usuarios(cedula) ON DELETE CASCADE,
    INDEX idx_asesor (asesor_cedula),
    INDEX idx_coordinador (coordinador_cedula),
    INDEX idx_estado (estado),
    INDEX idx_prioridad (prioridad),
    INDEX idx_fecha_creacion (fecha_creacion)
);

-- Crear tabla de bases de clientes
CREATE TABLE IF NOT EXISTS bases_clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    coordinador_cedula VARCHAR(20) NOT NULL,
    total_clientes INT DEFAULT 0,
    clientes_activos INT DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (coordinador_cedula) REFERENCES usuarios(cedula) ON DELETE CASCADE,
    INDEX idx_coordinador (coordinador_cedula)
);

-- Insertar datos de ejemplo para el coordinador linaRo1 (cedula: 5210251)
INSERT INTO bases_clientes (nombre, descripcion, coordinador_cedula, total_clientes, clientes_activos) VALUES
('Base Principal', 'Clientes principales del sistema', '5210251', 120, 95),
('Base Secundaria', 'Clientes secundarios', '5210251', 80, 60),
('Base Prospectos', 'Clientes potenciales', '5210251', 50, 30);

-- Insertar algunos clientes de ejemplo
INSERT INTO clientes (cedula, nombre_completo, telefono, email, estado, asesor_cedula, coordinador_cedula, fecha_creacion) VALUES
('11111111', 'Juan Pérez', '3001234567', 'juan@email.com', 'activo', '25412365', '5210251', '2025-01-01 10:00:00'),
('22222222', 'María García', '3002345678', 'maria@email.com', 'activo', '25412365', '5210251', '2025-01-02 11:00:00'),
('33333333', 'Carlos López', '3003456789', 'carlos@email.com', 'prospecto', '25412365', '5210251', '2025-01-03 12:00:00'),
('44444444', 'Ana Martínez', '3004567890', 'ana@email.com', 'activo', '25412365', '5210251', '2025-01-04 13:00:00'),
('55555555', 'Luis Rodríguez', '3005678901', 'luis@email.com', 'inactivo', '25412365', '5210251', '2025-01-05 14:00:00');

-- Insertar algunas tareas de ejemplo
INSERT INTO tareas (titulo, descripcion, tipo, prioridad, estado, asesor_cedula, coordinador_cedula, creado_por, fecha_creacion) VALUES
('Llamada de seguimiento', 'Llamar a cliente para seguimiento', 'llamada', 'media', 'completada', '25412365', '5210251', '5210251', '2025-01-20 09:00:00'),
('Visita a cliente', 'Visitar cliente en oficina', 'visita', 'alta', 'completada', '25412365', '5210251', '5210251', '2025-01-21 10:00:00'),
('Reporte mensual', 'Generar reporte de ventas', 'reporte', 'media', 'pendiente', '25412365', '5210251', '5210251', '2025-01-22 11:00:00'),
('Seguimiento prospecto', 'Seguir con cliente potencial', 'seguimiento', 'baja', 'en_progreso', '25412365', '5210251', '5210251', '2025-01-23 12:00:00'),
('Llamada urgente', 'Llamada importante al cliente', 'llamada', 'urgente', 'pendiente', '25412365', '5210251', '5210251', '2025-01-24 13:00:00');
