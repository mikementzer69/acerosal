-- ============================================================================
-- SCRIPT SQL: MÓDULO DE BANCOS Y TESORERÍA — ERP ACEROSAL
-- Motor: MySQL / MariaDB (InnoDB, utf8mb4)
-- Seguro de ejecutar múltiples veces (idempotente)
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. TABLA: bancos_cuentas (Catálogo de Cuentas Bancarias y Cajas)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bancos_cuentas` (
    `id_cuenta_bancaria` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `nombre_banco` VARCHAR(100) NOT NULL COMMENT 'Ej: Banco Agricola, Banco Cuscatlan, Caja General',
    `numero_cuenta` VARCHAR(50) NOT NULL COMMENT 'Ej: 500-012345-6 o CAJA-01',
    `alias` VARCHAR(80) DEFAULT NULL COMMENT 'Nombre corto para selectores',
    `tipo_cuenta` VARCHAR(25) NOT NULL DEFAULT 'CORRIENTE' COMMENT 'CORRIENTE, AHORRO, CAJA_GENERAL, CAJA_CHICA',
    `moneda` VARCHAR(10) NOT NULL DEFAULT 'USD',
    `titular` VARCHAR(150) DEFAULT NULL,
    `saldo_inicial` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `fecha_saldo_inicial` DATE NOT NULL,
    `saldo_actual` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Saldo en libros actualizado transaccionalmente',
    `id_cuenta_contable` BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Enlace opcional al catalogo contable (cuentas.id)',
    `es_caja_defecto` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 si es la Caja General por defecto para cobros en efectivo',
    `activa` TINYINT(1) NOT NULL DEFAULT 1,
    `observaciones` VARCHAR(300) DEFAULT NULL,
    `creado_por` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_cuenta_bancaria`),
    UNIQUE KEY `uk_bancos_cta_emp_num` (`id_empresa`, `nombre_banco`, `numero_cuenta`),
    KEY `idx_bancos_cta_empresa` (`id_empresa`, `activa`, `tipo_cuenta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. TABLA: bancos_chequeras (Control de Talonarios de Cheques por Cuenta)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bancos_chequeras` (
    `id_chequera` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_cuenta_bancaria` INT(11) UNSIGNED NOT NULL,
    `serie` VARCHAR(20) DEFAULT NULL,
    `numero_inicio` INT(11) UNSIGNED NOT NULL,
    `numero_fin` INT(11) UNSIGNED NOT NULL,
    `correlativo_actual` INT(11) UNSIGNED NOT NULL COMMENT 'Siguiente numero de cheque disponible',
    `estado` VARCHAR(20) NOT NULL DEFAULT 'ACTIVA' COMMENT 'ACTIVA, AGOTADA, INACTIVA',
    `observaciones` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_chequera`),
    KEY `idx_cheq_cuenta` (`id_cuenta_bancaria`, `estado`),
    CONSTRAINT `fk_cheq_cuenta` FOREIGN KEY (`id_cuenta_bancaria`) REFERENCES `bancos_cuentas` (`id_cuenta_bancaria`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. TABLA: bancos_conciliaciones (Cabecera de Conciliaciones Mensuales — Fase 2)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bancos_conciliaciones` (
    `id_conciliacion` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_cuenta_bancaria` INT(11) UNSIGNED NOT NULL,
    `anio` SMALLINT(4) UNSIGNED NOT NULL,
    `mes` TINYINT(2) UNSIGNED NOT NULL,
    `fecha_corte` DATE NOT NULL,
    `saldo_banco_extracto` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `depositos_transito` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `cheques_transito` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `saldo_libros` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `diferencia` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `estado` VARCHAR(20) NOT NULL DEFAULT 'BORRADOR' COMMENT 'BORRADOR, CERRADA',
    `observaciones` VARCHAR(500) DEFAULT NULL,
    `creado_por` INT(11) DEFAULT NULL,
    `cerrado_por` INT(11) DEFAULT NULL,
    `cerrado_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_conciliacion`),
    UNIQUE KEY `uk_conc_cuenta_periodo` (`id_cuenta_bancaria`, `anio`, `mes`),
    CONSTRAINT `fk_conc_cuenta` FOREIGN KEY (`id_cuenta_bancaria`) REFERENCES `bancos_cuentas` (`id_cuenta_bancaria`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. TABLA: bancos_movimientos (Libro Auxiliar de Bancos y Caja)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bancos_movimientos` (
    `id_movimiento` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_cuenta_bancaria` INT(11) UNSIGNED NOT NULL,
    `fecha` DATE NOT NULL,
    `tipo` VARCHAR(15) NOT NULL COMMENT 'INGRESO, EGRESO',
    `subtipo` VARCHAR(35) NOT NULL DEFAULT 'MANUAL' COMMENT 'DEPOSITO_CXC, REMESA_INGRESO, REMESA_EGRESO, PAGO_CXP, CHEQUE, TRASPASO_INGRESO, TRASPASO_EGRESO, COMISION, NOTA_DEBITO, NOTA_CREDITO, GASTO_DIRECTO, SALDO_INICIAL',
    `numero_documento` VARCHAR(60) DEFAULT NULL COMMENT 'No. cheque, boleta, transferencia, recibo o remesa',
    `beneficiario_origen` VARCHAR(180) DEFAULT NULL COMMENT 'Cliente, proveedor, banco o destinatario',
    `concepto` VARCHAR(400) NOT NULL,
    `monto` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `saldo_posterior` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `origen_modulo` VARCHAR(25) NOT NULL DEFAULT 'MANUAL' COMMENT 'CXC, CXP, MANUAL, TRASPASO, REMESA',
    `origen_id` INT(11) UNSIGNED DEFAULT NULL COMMENT 'ID de cxc_pagos, cxp_pagos, bancos_remesas o movimiento par',
    `id_chequera` INT(11) UNSIGNED DEFAULT NULL,
    `estado_cheque` VARCHAR(20) DEFAULT NULL COMMENT 'NULL si no es cheque; EMITIDO, ENTREGADO, COBRADO, ANULADO',
    `conciliado` TINYINT(1) NOT NULL DEFAULT 0,
    `id_conciliacion` INT(11) UNSIGNED DEFAULT NULL,
    `fecha_conciliacion` DATE DEFAULT NULL,
    `id_asiento` BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reservado para integracion contable (Fase 5)',
    `estado` VARCHAR(20) NOT NULL DEFAULT 'APLICADO' COMMENT 'APLICADO, ANULADO',
    `motivo_anulacion` VARCHAR(255) DEFAULT NULL,
    `registrado_por` INT(11) DEFAULT NULL,
    `anulado_por` INT(11) DEFAULT NULL,
    `anulado_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_movimiento`),
    KEY `idx_bmov_cuenta_fecha` (`id_cuenta_bancaria`, `fecha`, `id_movimiento`),
    KEY `idx_bmov_emp_estado` (`id_empresa`, `estado`, `fecha`),
    KEY `idx_bmov_origen` (`origen_modulo`, `origen_id`),
    KEY `idx_bmov_conciliado` (`id_cuenta_bancaria`, `conciliado`, `estado`),
    CONSTRAINT `fk_bmov_cuenta` FOREIGN KEY (`id_cuenta_bancaria`) REFERENCES `bancos_cuentas` (`id_cuenta_bancaria`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. TABLA: bancos_remesas (Agrupación de Cobros en Efectivo/Cheque -> Banco)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bancos_remesas` (
    `id_remesa` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `numero_remesa` VARCHAR(40) NOT NULL,
    `id_cuenta_origen` INT(11) UNSIGNED NOT NULL COMMENT 'Normalmente Caja General',
    `id_cuenta_destino` INT(11) UNSIGNED NOT NULL COMMENT 'Cuenta Bancaria destino',
    `fecha_remesa` DATE NOT NULL,
    `numero_boleta` VARCHAR(60) DEFAULT NULL,
    `monto_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `cantidad_recibos` INT(11) UNSIGNED NOT NULL DEFAULT 0,
    `id_movimiento_egreso` INT(11) UNSIGNED DEFAULT NULL,
    `id_movimiento_ingreso` INT(11) UNSIGNED DEFAULT NULL,
    `observaciones` VARCHAR(350) DEFAULT NULL,
    `estado` VARCHAR(20) NOT NULL DEFAULT 'APLICADA' COMMENT 'APLICADA, ANULADA',
    `registrado_por` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_remesa`),
    UNIQUE KEY `uk_bancos_rem_num` (`id_empresa`, `numero_remesa`),
    KEY `idx_bancos_rem_fecha` (`id_empresa`, `fecha_remesa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. ENLACE DE cxc_pagos CON BANCOS (Idempotente: solo agrega columnas si no existen)
-- ----------------------------------------------------------------------------
SET @col_cta := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cxc_pagos' AND COLUMN_NAME = 'id_cuenta_bancaria'
);
SET @sql_cta := IF(@col_cta = 0,
    'ALTER TABLE `cxc_pagos` ADD COLUMN `id_cuenta_bancaria` INT(11) UNSIGNED NULL AFTER `forma_pago`, ADD COLUMN `id_movimiento_banco` INT(11) UNSIGNED NULL AFTER `id_cuenta_bancaria`, ADD COLUMN `id_remesa` INT(11) UNSIGNED NULL AFTER `id_movimiento_banco`, ADD KEY `idx_cxc_pagos_cta_banco` (`id_cuenta_bancaria`)',
    'SELECT 1'
);
PREPARE stmt_cta FROM @sql_cta;
EXECUTE stmt_cta;
DEALLOCATE PREPARE stmt_cta;

-- ----------------------------------------------------------------------------
-- 7. CUENTA BASE INICIAL: Caja General (se crea solo si la empresa 1 no tiene cuentas)
-- ----------------------------------------------------------------------------
INSERT INTO `bancos_cuentas` (`id_empresa`, `nombre_banco`, `numero_cuenta`, `alias`, `tipo_cuenta`, `moneda`, `saldo_inicial`, `fecha_saldo_inicial`, `saldo_actual`, `es_caja_defecto`, `activa`, `observaciones`)
SELECT 1, 'Caja General', 'CAJA-01', 'Caja General (Efectivo)', 'CAJA_GENERAL', 'USD', 0.00, CURDATE(), 0.00, 1, 1, 'Cuenta base automática para cobros en efectivo y remesas'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `bancos_cuentas` WHERE `id_empresa` = 1 AND `tipo_cuenta` = 'CAJA_GENERAL'
);
