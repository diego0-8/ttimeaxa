-- ===============================================
-- TABLA: asignaciones_asesores (Versión Simplificada)
-- Propósito: Gestionar las tareas asignadas por el coordinador a sus asesores
-- ===============================================

CREATE TABLE IF NOT EXISTS `asignaciones_asesores` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `coordinador_cedula` VARCHAR(20) NOT NULL COMMENT 'Cédula del coordinador que asigna la tarea',
    `asesor_cedula` VARCHAR(20) NOT NULL COMMENT 'Cédula del asesor al que se asigna la tarea',
    `titulo` VARCHAR(255) NOT NULL COMMENT 'Título de la tarea asignada',
    `descripcion` TEXT COMMENT 'Descripción detallada de la tarea',
    `tipo_tarea` ENUM('llamada', 'gestion', 'seguimiento', 'revision', 'otro') NOT NULL DEFAULT 'llamada' COMMENT 'Tipo de tarea a realizar',
    `prioridad` ENUM('baja', 'media', 'alta', 'urgente') NOT NULL DEFAULT 'media' COMMENT 'Prioridad de la tarea',
    `estado` ENUM('pendiente', 'en_progreso', 'completada', 'cancelada', 'pausada') NOT NULL DEFAULT 'pendiente' COMMENT 'Estado actual de la tarea',
    `fecha_asignacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y hora de asignación',
    `fecha_limite` DATETIME COMMENT 'Fecha límite para completar la tarea',
    `fecha_inicio` DATETIME COMMENT 'Fecha y hora de inicio de la tarea',
    `fecha_completada` DATETIME COMMENT 'Fecha y hora de finalización de la tarea',
    `cliente_id` INT(11) COMMENT 'ID del cliente relacionado (opcional)',
    `base_id` VARCHAR(50) COMMENT 'ID de la base de clientes relacionada (opcional)',
    `observaciones` TEXT COMMENT 'Observaciones adicionales del coordinador',
    `resultado` TEXT COMMENT 'Resultado o comentarios del asesor al completar',
    `valor_objetivo` DECIMAL(15,2) DEFAULT 0.00 COMMENT 'Valor objetivo de la tarea (si aplica)',
    `valor_logrado` DECIMAL(15,2) DEFAULT 0.00 COMMENT 'Valor logrado en la tarea (si aplica)',
    `tiempo_estimado` INT(11) DEFAULT 0 COMMENT 'Tiempo estimado en minutos',
    `tiempo_real` INT(11) DEFAULT 0 COMMENT 'Tiempo real empleado en minutos',
    `archivos_adjuntos` JSON COMMENT 'Lista de archivos adjuntos (URLs o nombres)',
    `recordatorios` JSON COMMENT 'Recordatorios programados para la tarea',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación del registro',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de última actualización',
    PRIMARY KEY (`id`),
    INDEX `idx_coordinador` (`coordinador_cedula`),
    INDEX `idx_asesor` (`asesor_cedula`),
    INDEX `idx_estado` (`estado`),
    INDEX `idx_prioridad` (`prioridad`),
    INDEX `idx_fecha_asignacion` (`fecha_asignacion`),
    INDEX `idx_fecha_limite` (`fecha_limite`),
    INDEX `idx_tipo_tarea` (`tipo_tarea`),
    INDEX `idx_cliente` (`cliente_id`),
    INDEX `idx_base` (`base_id`),
    INDEX `idx_coordinador_asesor_estado` (`coordinador_cedula`, `asesor_cedula`, `estado`),
    INDEX `idx_fecha_asignacion_estado` (`fecha_asignacion`, `estado`),
    INDEX `idx_fecha_limite_estado` (`fecha_limite`, `estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla para gestionar tareas asignadas por coordinadores a asesores';

-- ===============================================
-- VISTAS ÚTILES
-- ===============================================

-- Vista para tareas activas del coordinador
CREATE OR REPLACE VIEW `v_tareas_activas_coordinador` AS
SELECT 
    aa.id,
    aa.titulo,
    aa.descripcion,
    aa.tipo_tarea,
    aa.prioridad,
    aa.estado,
    aa.fecha_asignacion,
    aa.fecha_limite,
    aa.fecha_inicio,
    aa.fecha_completada,
    aa.observaciones,
    aa.resultado,
    aa.valor_objetivo,
    aa.valor_logrado,
    aa.tiempo_estimado,
    aa.tiempo_real,
    u_asesor.nombre_completo AS asesor_nombre,
    u_asesor.usuario AS asesor_usuario,
    u_coordinador.nombre_completo AS coordinador_nombre,
    c.nombre AS cliente_nombre,
    CASE 
        WHEN aa.fecha_limite IS NULL THEN 'Sin límite'
        WHEN aa.fecha_limite < NOW() AND aa.estado != 'completada' THEN 'Vencida'
        WHEN aa.fecha_limite <= DATE_ADD(NOW(), INTERVAL 1 DAY) AND aa.estado != 'completada' THEN 'Por vencer'
        ELSE 'En tiempo'
    END AS estado_vencimiento
FROM `asignaciones_asesores` aa
LEFT JOIN `usuarios` u_asesor ON aa.asesor_cedula = u_asesor.cedula
LEFT JOIN `usuarios` u_coordinador ON aa.coordinador_cedula = u_coordinador.cedula
LEFT JOIN `clientes` c ON aa.cliente_id = c.id
WHERE aa.estado IN ('pendiente', 'en_progreso', 'pausada');

-- Vista para estadísticas de tareas
CREATE OR REPLACE VIEW `v_estadisticas_tareas_coordinador` AS
SELECT 
    coordinador_cedula,
    COUNT(*) AS total_tareas,
    SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) AS tareas_pendientes,
    SUM(CASE WHEN estado = 'en_progreso' THEN 1 ELSE 0 END) AS tareas_en_progreso,
    SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) AS tareas_completadas,
    SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) AS tareas_canceladas,
    SUM(CASE WHEN estado = 'pausada' THEN 1 ELSE 0 END) AS tareas_pausadas,
    SUM(CASE WHEN fecha_limite < NOW() AND estado != 'completada' THEN 1 ELSE 0 END) AS tareas_vencidas,
    SUM(CASE WHEN fecha_limite <= DATE_ADD(NOW(), INTERVAL 1 DAY) AND estado != 'completada' THEN 1 ELSE 0 END) AS tareas_por_vencer,
    AVG(tiempo_real) AS tiempo_promedio_minutos,
    SUM(valor_logrado) AS valor_total_logrado,
    SUM(valor_objetivo) AS valor_total_objetivo
FROM `asignaciones_asesores`
GROUP BY coordinador_cedula;
