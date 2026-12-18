-- ============================================================================
-- SCRIPT SQL: BITÁCORA DE LOTES ELIMINADOS — ERP ACEROSAL
-- Motor: MySQL / MariaDB (InnoDB, utf8mb4)
-- Seguro de ejecutar múltiples veces (idempotente)
-- ============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `bitacora_lotes_eliminados` (
    `id_bitacora` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL,
    `id_producto` INT(11) NOT NULL,
    `codigo_producto` VARCHAR(100) DEFAULT NULL,
    `descripcion_producto` VARCHAR(255) DEFAULT NULL,
    `id_lote` INT(11) NOT NULL,
    `codigo_lote` VARCHAR(100) NOT NULL,
    `fecha_ingreso_lote` DATE DEFAULT NULL,
    `total_piezas_eliminadas` INT(11) NOT NULL DEFAULT 0,
    `metros_eliminados` DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
    `libras_eliminadas` DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
    `detalle_piezas` LONGTEXT DEFAULT NULL COMMENT 'JSON con desglose de piezas dadas de baja',
    `motivo` VARCHAR(500) NOT NULL,
    `id_usuario` INT(11) DEFAULT NULL,
    `nombre_usuario` VARCHAR(150) DEFAULT NULL,
    `ip_origen` VARCHAR(45) DEFAULT NULL,
    `fecha_eliminacion` DATETIME NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_bitacora`),
    KEY `idx_bitacora_lote_emp_prod` (`id_empresa`, `id_producto`),
    KEY `idx_bitacora_lote_id` (`id_lote`),
    KEY `idx_bitacora_lote_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
