-- Script para crear las tablas de clientes y contratos
-- Base de datos: axa

USE axa;

-- Tabla CLIENTES
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    `TIPO DE IDENTIFICACION` ENUM('CC', 'TI', 'CE', 'RC', 'PA', 'MS', 'AS') NOT NULL COMMENT 'Tipo de identificación del cliente',
    `IDENTIFICACION` VARCHAR(20) NOT NULL UNIQUE COMMENT 'Número de identificación del cliente',
    `NOMBRE CONTRATANTE` VARCHAR(255) NOT NULL COMMENT 'Nombre completo del contratante',
    `CIUDAD` VARCHAR(100) NOT NULL COMMENT 'Ciudad del cliente',
    `TEL 1` VARCHAR(15) NULL COMMENT 'Teléfono principal',
    `TEL 2` VARCHAR(15) NULL COMMENT 'Teléfono secundario',
    `TEL 3` VARCHAR(15) NULL COMMENT 'Teléfono adicional 1',
    `TEL 4` VARCHAR(15) NULL COMMENT 'Teléfono adicional 2',
    `EMAIL CONTRATANTE` VARCHAR(255) NULL COMMENT 'Correo electrónico del contratante',
    `FECHA CREACION` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación del registro',
    `FECHA ACTUALIZACION` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de última actualización',
    `ESTADO` ENUM('activo', 'inactivo') DEFAULT 'activo' COMMENT 'Estado del cliente',
    INDEX idx_identificacion (`IDENTIFICACION`),
    INDEX idx_nombre (`NOMBRE CONTRATANTE`),
    INDEX idx_ciudad (`CIUDAD`),
    INDEX idx_estado (`ESTADO`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla de clientes del sistema';

-- Tabla CONTRATOS
CREATE TABLE IF NOT EXISTS contratos (
    `CONTRATO` VARCHAR(50) PRIMARY KEY COMMENT 'Número único del contrato',
    `ID_CLIENTE` INT NOT NULL COMMENT 'ID del cliente propietario del contrato',
    `MODALIDAD DE PAGO` ENUM('mensual', 'semanal', 'diario') NOT NULL COMMENT 'Modalidad de pago del contrato',
    `FRANJA` VARCHAR(50) NOT NULL COMMENT 'Estado o franja del cliente',
    `DIAS EN MORA` INT DEFAULT 0 COMMENT 'Días que el cliente lleva en mora',
    `EDAD MORA` VARCHAR(10) DEFAULT '0-30' COMMENT 'Rango de edad de la mora (0-30, 31-60, etc.)',
    `TOTAL CARTERA` DECIMAL(15,2) DEFAULT 0.00 COMMENT 'Valor total de la cartera adeudada',
    `FECHA CREACION` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación del contrato',
    `FECHA ACTUALIZACION` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de última actualización',
    `ESTADO` ENUM('activo', 'inactivo', 'cancelado') DEFAULT 'activo' COMMENT 'Estado del contrato',
    FOREIGN KEY (`ID_CLIENTE`) REFERENCES clientes(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_cliente (`ID_CLIENTE`),
    INDEX idx_modalidad (`MODALIDAD DE PAGO`),
    INDEX idx_franja (`FRANJA`),
    INDEX idx_dias_mora (`DIAS EN MORA`),
    INDEX idx_estado (`ESTADO`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabla de contratos del sistema';

-- Insertar datos de ejemplo
INSERT INTO clientes (`TIPO DE IDENTIFICACION`, `IDENTIFICACION`, `NOMBRE CONTRATANTE`, `CIUDAD`, `TEL 1`, `TEL 2`, `EMAIL CONTRATANTE`) VALUES
('CC', '12345678', 'Juan Pérez García', 'Bogotá', '3001234567', '6012345678', 'juan.perez@email.com'),
('CC', '87654321', 'María López Rodríguez', 'Medellín', '3008765432', '6048765432', 'maria.lopez@email.com'),
('TI', 'TI123456', 'Carlos Mendoza Silva', 'Cali', '3001111111', '6021111111', 'carlos.mendoza@email.com'),
('CC', '11223344', 'Ana García Torres', 'Barranquilla', '3002222222', '6052222222', 'ana.garcia@email.com'),
('CE', 'CE987654', 'Luis Fernández Castro', 'Bucaramanga', '3003333333', '6073333333', 'luis.fernandez@email.com');

INSERT INTO contratos (`CONTRATO`, `ID_CLIENTE`, `MODALIDAD DE PAGO`, `FRANJA`, `DIAS EN MORA`, `EDAD MORA`, `TOTAL CARTERA`) VALUES
('CTR-001-2024', 1, 'mensual', 'A', 0, '0-30', 1500000.00),
('CTR-002-2024', 1, 'semanal', 'B', 15, '0-30', 800000.00),
('CTR-003-2024', 2, 'mensual', 'A', 0, '0-30', 2000000.00),
('CTR-004-2024', 3, 'diario', 'C', 45, '31-60', 500000.00),
('CTR-005-2024', 4, 'mensual', 'B', 5, '0-30', 1200000.00),
('CTR-006-2024', 5, 'semanal', 'A', 0, '0-30', 900000.00);

-- Verificar las tablas creadas
SELECT 'Tabla CLIENTES creada exitosamente' as mensaje;
SELECT 'Tabla CONTRATOS creada exitosamente' as mensaje;
SELECT 'Datos de ejemplo insertados' as mensaje;
