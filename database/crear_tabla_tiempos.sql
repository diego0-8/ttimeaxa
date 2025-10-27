-- ================================================
-- TABLA: tiempos
-- Propósito: Registrar todos los tiempos de operación de los asesores
-- ================================================

CREATE TABLE IF NOT EXISTS `tiempos` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `asesor_cedula` VARCHAR(20) NOT NULL COMMENT 'Cédula del asesor',
    `fecha` DATE NOT NULL COMMENT 'Fecha de la sesión',
    `hora_inicio_sesion` TIME NOT NULL COMMENT 'Hora de inicio de sesión',
    `hora_fin_sesion` TIME NULL COMMENT 'Hora de fin de sesión',
    `hora_inicio_pausa` TIME NULL COMMENT 'Hora de inicio de pausa',
    `hora_fin_pausa` TIME NULL COMMENT 'Hora de fin de pausa',
    `tipo_pausa` ENUM('break', 'almuerzo', 'bano', 'mantenimiento', 'pausa_activa', 'personal') NULL COMMENT 'Tipo de pausa',
    `tiempo_total_sesion` INT(11) DEFAULT 0 COMMENT 'Tiempo total de sesión en segundos',
    `tiempo_pausas` INT(11) DEFAULT 0 COMMENT 'Tiempo total de pausas en segundos',
    `tiempo_activo` INT(11) DEFAULT 0 COMMENT 'Tiempo activo (sesión - pausas) en segundos',
    `cliente_id` INT(11) NULL COMMENT 'ID del cliente gestionado',
    `hora_inicio_gestion` DATETIME NULL COMMENT 'Fecha y hora de inicio de gestión del cliente',
    `hora_fin_gestion` DATETIME NULL COMMENT 'Fecha y hora de fin de gestión del cliente',
    `tiempo_gestion` INT(11) DEFAULT 0 COMMENT 'Tiempo de gestión del cliente en segundos',
    `estado` ENUM('activa', 'pausada', 'finalizada', 'completada') NOT NULL DEFAULT 'activa' COMMENT 'Estado de la sesión',
    `ultima_actualizacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Última actualización del registro',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación del registro',
    `observaciones` TEXT NULL COMMENT 'Observaciones adicionales',
    PRIMARY KEY (`id`),
    INDEX `idx_asesor` (`asesor_cedula`),
    INDEX `idx_fecha` (`fecha`),
    INDEX `idx_estado` (`estado`),
    INDEX `idx_cliente` (`cliente_id`),
    INDEX `idx_asesor_fecha` (`asesor_cedula`, `fecha`),
    INDEX `idx_asesor_estado` (`asesor_cedula`, `estado`),
    FOREIGN KEY (`asesor_cedula`) REFERENCES `usuarios`(`cedula`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`cliente_id`) REFERENCES `clientes`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla para registrar tiempos de operación de asesores';

-- ================================================
-- VISTAS ÚTILES
-- ================================================

-- Vista para sesiones activas de asesores
CREATE OR REPLACE VIEW `v_sesiones_activas` AS
SELECT 
    t.id,
    t.asesor_cedula,
    u.nombre_completo as asesor_nombre,
    t.fecha,
    t.hora_inicio_sesion,
    t.hora_fin_sesion,
    t.estado,
    t.tiempo_total_sesion,
    t.tiempo_pausas,
    t.tiempo_activo
FROM tiempos t
INNER JOIN usuarios u ON t.asesor_cedula = u.cedula
WHERE t.estado IN ('activa', 'pausada')
ORDER BY t.ultima_actualizacion DESC;

-- Vista para reportes de tiempo diario
CREATE OR REPLACE VIEW `v_tiempos_diarios` AS
SELECT 
    t.asesor_cedula,
    u.nombre_completo as asesor_nombre,
    t.fecha,
    COUNT(*) as total_sesiones,
    SUM(t.tiempo_activo) as tiempo_activo_total,
    SUM(t.tiempo_pausas) as tiempo_pausas_total,
    SEC_TO_TIME(SUM(t.tiempo_activo)) as tiempo_activo_formato,
    SEC_TO_TIME(SUM(t.tiempo_pausas)) as tiempo_pausas_formato
FROM tiempos t
INNER JOIN usuarios u ON t.asesor_cedula = u.cedula
WHERE t.estado = 'finalizada'
GROUP BY t.asesor_cedula, u.nombre_completo, t.fecha
ORDER BY t.fecha DESC;

