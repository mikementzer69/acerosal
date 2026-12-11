-- ============================================================================
-- SCRIPT SQL: MÓDULO DE CUENTAS POR COBRAR (CxC) — ERP ACEROSAL
-- Motor: MySQL / MariaDB (InnoDB, utf8mb4)
-- Seguro de ejecutar múltiples veces (usa CREATE TABLE IF NOT EXISTS)
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 0. ROL: Contador (Se inserta automáticamente si aún no existe en `roles`)
-- ----------------------------------------------------------------------------
INSERT INTO `roles` (`name`, `inactivo`, `guard_name`, `created_at`, `updated_at`)
SELECT 'Contador', 0, 'Contador con acceso a Cuentas por Cobrar, Contabilidad e IVA', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `roles` WHERE UPPER(TRIM(`name`)) = 'CONTADOR'
);

-- ----------------------------------------------------------------------------
-- 1. TABLA: cxc_cuentas (Cartera de Documentos / Facturas por Cobrar)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cxc_cuentas` (
    `id_cxc` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_cliente` INT(11) NOT NULL,
    `id_vendedor` INT(11) DEFAULT NULL,
    `id_orden_despacho` INT(11) DEFAULT NULL,
    `origen` VARCHAR(25) NOT NULL DEFAULT 'DTE' COMMENT 'DTE, ORDEN_LOCAL, SALDO_INICIAL, MANUAL',
    `tipo_dte` VARCHAR(10) NOT NULL DEFAULT '03' COMMENT '01=FE, 03=CCF, 06=ND, 11=FEX, INI=Saldo Inicial, MAN=Manual',
    `numero_documento` VARCHAR(50) NOT NULL COMMENT 'Ej: CCF 13555, FE 802, INI-00001',
    `dte_numero_control` VARCHAR(45) DEFAULT NULL,
    `dte_codigo_generacion` VARCHAR(45) DEFAULT NULL,
    `fecha_emision` DATE NOT NULL,
    `dias_credito` INT(11) NOT NULL DEFAULT 0,
    `fecha_vencimiento` DATE NOT NULL,
    `monto_gravado` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `monto_iva` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `monto_perc_ret` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `monto_original` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `monto_abonado` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `monto_notas_credito` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `saldo_pendiente` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `estado` VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE' COMMENT 'PENDIENTE, PARCIAL, PAGADA, ANULADA',
    `observaciones` VARCHAR(500) DEFAULT NULL,
    `creado_por` INT(11) DEFAULT NULL,
    `anulado_por` INT(11) DEFAULT NULL,
    `motivo_anulacion` VARCHAR(255) DEFAULT NULL,
    `anulado_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_cxc`),
    KEY `idx_cxc_empresa_cliente` (`id_empresa`, `id_cliente`),
    KEY `idx_cxc_empresa_estado` (`id_empresa`, `estado`),
    KEY `idx_cxc_vencimiento` (`id_empresa`, `fecha_vencimiento`),
    KEY `idx_cxc_dte_uuid` (`id_empresa`, `dte_codigo_generacion`),
    KEY `idx_cxc_dte_control` (`id_empresa`, `dte_numero_control`),
    KEY `idx_cxc_orden` (`id_orden_despacho`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. TABLA: cxc_pagos (Cabecera de Recibos de Caja / Cobros)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cxc_pagos` (
    `id_pago` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_cliente` INT(11) NOT NULL,
    `numero_recibo` VARCHAR(35) NOT NULL COMMENT 'Correlativo por empresa: REC-000001',
    `fecha_pago` DATE NOT NULL,
    `forma_pago` VARCHAR(10) NOT NULL DEFAULT '01' COMMENT '01=Efectivo, 02=Tarjeta Deb, 03=Tarjeta Cred, 04=Cheque, 05=Transferencia, 99=Retencion 1% IVA / Otro',
    `banco` VARCHAR(100) DEFAULT NULL,
    `referencia` VARCHAR(100) DEFAULT NULL COMMENT 'No. cheque, voucher, transferencia o comprobante retencion',
    `monto_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `observaciones` VARCHAR(500) DEFAULT NULL,
    `registrado_por` INT(11) DEFAULT NULL,
    `id_asiento` BIGINT(20) UNSIGNED DEFAULT NULL COMMENT 'Reservado para futura integracion con Contabilidad',
    `estado` VARCHAR(20) NOT NULL DEFAULT 'APLICADO' COMMENT 'APLICADO, ANULADO',
    `motivo_anulacion` VARCHAR(255) DEFAULT NULL,
    `anulado_por` INT(11) DEFAULT NULL,
    `anulado_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pago`),
    UNIQUE KEY `uk_cxc_pagos_recibo` (`id_empresa`, `numero_recibo`),
    KEY `idx_cxc_pagos_cliente` (`id_empresa`, `id_cliente`),
    KEY `idx_cxc_pagos_fecha` (`id_empresa`, `fecha_pago`),
    KEY `idx_cxc_pagos_estado` (`id_empresa`, `estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. TABLA: cxc_pago_detalles (Aplicación de cada Recibo a 1 o N Facturas)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cxc_pago_detalles` (
    `id_pago_detalle` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_pago` INT(11) UNSIGNED NOT NULL,
    `id_cxc` INT(11) UNSIGNED NOT NULL,
    `tipo_aplicacion` VARCHAR(30) NOT NULL DEFAULT 'ABONO' COMMENT 'ABONO, RETENCION_1_IVA, DESCUENTO',
    `saldo_anterior` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `monto_aplicado` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `saldo_posterior` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pago_detalle`),
    KEY `idx_cxc_det_pago` (`id_pago`),
    KEY `idx_cxc_det_cuenta` (`id_cxc`),
    CONSTRAINT `fk_cxc_det_pago` FOREIGN KEY (`id_pago`) REFERENCES `cxc_pagos` (`id_pago`) ON DELETE CASCADE,
    CONSTRAINT `fk_cxc_det_cuenta` FOREIGN KEY (`id_cxc`) REFERENCES `cxc_cuentas` (`id_cxc`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. TABLA: cxc_movimientos (Kárdex / Auxiliar Financiero del Cliente)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cxc_movimientos` (
    `id_movimiento` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_cliente` INT(11) NOT NULL,
    `id_cxc` INT(11) UNSIGNED DEFAULT NULL,
    `id_pago` INT(11) UNSIGNED DEFAULT NULL,
    `fecha` DATE NOT NULL,
    `tipo_movimiento` VARCHAR(30) NOT NULL COMMENT 'CARGO_DTE, SALDO_INICIAL, CARGO_MANUAL, ABONO_RECIBO, NOTA_CREDITO, ANULACION_PAGO, ANULACION_CARGO',
    `referencia` VARCHAR(80) DEFAULT NULL,
    `dte_referencia_uuid` VARCHAR(45) DEFAULT NULL COMMENT 'UUID de Nota de Credito DTE aplicada para evitar duplicidad',
    `cargo` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `abono` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `saldo_acumulado` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `concepto` VARCHAR(300) DEFAULT NULL,
    `id_usuario` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_movimiento`),
    KEY `idx_cxc_mov_cliente_fecha` (`id_empresa`, `id_cliente`, `fecha`, `id_movimiento`),
    KEY `idx_cxc_mov_cxc` (`id_cxc`),
    KEY `idx_cxc_mov_pago` (`id_pago`),
    KEY `idx_cxc_mov_dte_ref` (`id_empresa`, `dte_referencia_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. TABLA: cxc_promesas_pago (Promesas de Pago y Proyección de Cash Flow)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cxc_promesas_pago` (
    `id_promesa` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT(11) NOT NULL DEFAULT 1,
    `id_cxc` INT(11) UNSIGNED NOT NULL,
    `id_cliente` INT(11) NOT NULL,
    `fecha_promesa` DATE NOT NULL COMMENT 'Fecha comprometida por el cliente para realizar el pago',
    `monto_prometido` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `monto_cumplido` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `contacto_cliente` VARCHAR(150) DEFAULT NULL COMMENT 'Persona que comprometio el pago',
    `canal` VARCHAR(30) NOT NULL DEFAULT 'LLAMADA' COMMENT 'LLAMADA, WHATSAPP, CORREO, VISITA, OTRO',
    `observaciones` VARCHAR(500) DEFAULT NULL,
    `estado` VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE' COMMENT 'PENDIENTE, PARCIAL, CUMPLIDA, INCUMPLIDA, CANCELADA',
    `id_pago_cumplimiento` INT(11) UNSIGNED DEFAULT NULL,
    `cumplida_at` DATETIME DEFAULT NULL,
    `registrado_por` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_promesa`),
    KEY `idx_cxc_prom_emp_fecha` (`id_empresa`, `fecha_promesa`, `estado`),
    KEY `idx_cxc_prom_cuenta` (`id_cxc`, `estado`),
    KEY `idx_cxc_prom_cliente` (`id_empresa`, `id_cliente`),
    CONSTRAINT `fk_cxc_prom_cuenta` FOREIGN KEY (`id_cxc`) REFERENCES `cxc_cuentas` (`id_cxc`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
