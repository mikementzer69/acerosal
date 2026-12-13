-- ============================================================================
-- SCRIPT SQL: MÓDULO DE CUENTAS POR PAGAR (CxP) — ERP ACEROSAL
-- Motor: MySQL / MariaDB (InnoDB, utf8mb4)
-- Seguro de ejecutar múltiples veces (idempotente)
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. TABLA: cxp_cuentas (Cartera de Facturas de Compras y Gastos por Pagar)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cxp_cuentas` (
    `id_cxp` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_proveedor` INT(11) NOT NULL,
    `id_compra` INT(11) DEFAULT NULL COMMENT 'Enlace opcional a tabla compras',
    `origen` VARCHAR(25) NOT NULL DEFAULT 'GASTO' COMMENT 'COMPRA, GASTO, SALDO_INICIAL, MANUAL',
    `tipo_documento` VARCHAR(20) NOT NULL DEFAULT 'CCF' COMMENT 'CCF, FAC, IMPORT, RECIBO, ND, INI',
    `numero_documento` VARCHAR(60) NOT NULL,
    `fecha_emision` DATE NOT NULL,
    `dias_credito` INT(11) NOT NULL DEFAULT 30,
    `fecha_vencimiento` DATE NOT NULL,
    `categoria_gasto` VARCHAR(80) DEFAULT NULL COMMENT 'Inventario/Acero, Fletes/Aduana, Servicios Basicos, Alquiler, Honorarios, Impuestos, Otros',
    `monto_original` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `monto_pagado` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `saldo_pendiente` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `estado` VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE' COMMENT 'PENDIENTE, PARCIAL, PAGADA, ANULADA',
    `observaciones` VARCHAR(500) DEFAULT NULL,
    `creado_por` INT(11) DEFAULT NULL,
    `anulado_por` INT(11) DEFAULT NULL,
    `motivo_anulacion` VARCHAR(255) DEFAULT NULL,
    `anulado_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_cxp`),
    KEY `idx_cxp_emp_prov` (`id_empresa`, `id_proveedor`),
    KEY `idx_cxp_emp_estado` (`id_empresa`, `estado`),
    KEY `idx_cxp_venc` (`id_empresa`, `fecha_vencimiento`),
    KEY `idx_cxp_compra` (`id_empresa`, `id_compra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. TABLA: cxp_pagos (Comprobantes de Egreso / Pagos a Proveedores)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cxp_pagos` (
    `id_pago_cxp` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_proveedor` INT(11) NOT NULL,
    `numero_egreso` VARCHAR(40) NOT NULL COMMENT 'Correlativo por empresa: EGR-000001',
    `fecha_pago` DATE NOT NULL,
    `forma_pago` VARCHAR(25) NOT NULL DEFAULT 'TRANSFERENCIA' COMMENT 'CHEQUE, TRANSFERENCIA, EFECTIVO, TARJETA, OTRO',
    `id_cuenta_bancaria` INT(11) UNSIGNED DEFAULT NULL COMMENT 'Cuenta de Bancos/Caja de donde sale el dinero',
    `id_movimiento_banco` INT(11) UNSIGNED DEFAULT NULL COMMENT 'Enlace automatico a bancos_movimientos',
    `numero_cheque_ref` VARCHAR(60) DEFAULT NULL COMMENT 'N° cheque asignado o referencia transferencia',
    `monto_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Total rebajado de CxP (incluye retenciones/descuentos)',
    `monto_banco` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Monto liquido realmente desembolsado de Banco/Caja',
    `monto_retenciones` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Retencion Renta 10%, Retencion IVA 1%, Descuentos',
    `observaciones` VARCHAR(500) DEFAULT NULL,
    `estado` VARCHAR(20) NOT NULL DEFAULT 'APLICADO' COMMENT 'APLICADO, ANULADO',
    `id_asiento` BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reservado para integracion contable (Fase 5)',
    `registrado_por` INT(11) DEFAULT NULL,
    `anulado_por` INT(11) DEFAULT NULL,
    `motivo_anulacion` VARCHAR(255) DEFAULT NULL,
    `anulado_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pago_cxp`),
    UNIQUE KEY `uk_cxp_pagos_num` (`id_empresa`, `numero_egreso`),
    KEY `idx_cxp_pagos_prov` (`id_empresa`, `id_proveedor`),
    KEY `idx_cxp_pagos_fecha` (`id_empresa`, `fecha_pago`),
    KEY `idx_cxp_pagos_bco` (`id_cuenta_bancaria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. TABLA: cxp_pago_detalles (Aplicación de Egreso a 1 o N Facturas)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cxp_pago_detalles` (
    `id_pago_detalle` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_pago_cxp` INT(11) UNSIGNED NOT NULL,
    `id_cxp` INT(11) UNSIGNED NOT NULL,
    `tipo_aplicacion` VARCHAR(30) NOT NULL DEFAULT 'ABONO' COMMENT 'ABONO, RETENCION_RENTA_10, RETENCION_IVA_1, DESCUENTO',
    `saldo_anterior` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `monto_aplicado` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `saldo_posterior` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pago_detalle`),
    KEY `idx_cxp_det_pago` (`id_pago_cxp`),
    KEY `idx_cxp_det_cta` (`id_cxp`),
    CONSTRAINT `fk_cxp_det_pago` FOREIGN KEY (`id_pago_cxp`) REFERENCES `cxp_pagos` (`id_pago_cxp`) ON DELETE CASCADE,
    CONSTRAINT `fk_cxp_det_cta` FOREIGN KEY (`id_cxp`) REFERENCES `cxp_cuentas` (`id_cxp`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. TABLA: cxp_movimientos (Kárdex / Estado de Cuenta del Proveedor)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cxp_movimientos` (
    `id_movimiento` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_proveedor` INT(11) NOT NULL,
    `id_cxp` INT(11) UNSIGNED DEFAULT NULL,
    `id_pago_cxp` INT(11) UNSIGNED DEFAULT NULL,
    `fecha` DATE NOT NULL,
    `tipo_movimiento` VARCHAR(30) NOT NULL COMMENT 'CARGO_COMPRA, CARGO_GASTO, SALDO_INICIAL, PAGO_EGRESO, ANULACION_PAGO, ANULACION_CARGO',
    `referencia` VARCHAR(80) DEFAULT NULL,
    `cargo` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Aumenta deuda por pagar',
    `abono` DECIMAL(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Disminuye deuda por pagar',
    `saldo_acumulado` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `concepto` VARCHAR(350) DEFAULT NULL,
    `id_usuario` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_movimiento`),
    KEY `idx_cxp_mov_prov_fecha` (`id_empresa`, `id_proveedor`, `fecha`, `id_movimiento`),
    KEY `idx_cxp_mov_cxp` (`id_cxp`),
    KEY `idx_cxp_mov_pago` (`id_pago_cxp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. COLUMNAS DTE FISCALES EN cxp_cuentas (Idempotente para importación JSON MH)
-- ----------------------------------------------------------------------------
SET @col_cxp_dte := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cxp_cuentas' AND COLUMN_NAME = 'dte_codigo_generacion'
);
SET @sql_cxp_dte := IF(@col_cxp_dte = 0,
    'ALTER TABLE `cxp_cuentas`
        ADD COLUMN `dte_codigo_generacion` VARCHAR(60) NULL AFTER `numero_documento`,
        ADD COLUMN `dte_numero_control` VARCHAR(60) NULL AFTER `dte_codigo_generacion`,
        ADD COLUMN `dte_sello_recibido` VARCHAR(80) NULL AFTER `dte_numero_control`,
        ADD COLUMN `condicion_operacion` TINYINT(2) NOT NULL DEFAULT 2 COMMENT "1=Contado, 2=Credito, 3=Otro" AFTER `dte_sello_recibido`,
        ADD COLUMN `monto_gravado` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `categoria_gasto`,
        ADD COLUMN `monto_exento` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `monto_gravado`,
        ADD COLUMN `monto_iva` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `monto_exento`,
        ADD COLUMN `monto_ret_perc` DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER `monto_iva`,
        ADD KEY `idx_cxp_dte_uuid` (`id_empresa`, `dte_codigo_generacion`)',
    'SELECT 1'
);
PREPARE stmt_cxp_dte FROM @sql_cxp_dte;
EXECUTE stmt_cxp_dte;
DEALLOCATE PREPARE stmt_cxp_dte;
