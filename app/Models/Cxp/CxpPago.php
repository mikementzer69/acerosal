<?php

namespace App\Models\Cxp;

use App\Models\Bancos\BancoCuenta;
use App\Models\Bancos\BancoMovimiento;
use App\Models\Inventario\Empresa;
use App\Models\Inventario\Proveedor;
use App\Models\Inventario\Usuario;
use Illuminate\Database\Eloquent\Model;

class CxpPago extends Model
{
    protected $table = 'cxp_pagos';
    protected $primaryKey = 'id_pago_cxp';

    public const FORMAS_PAGO = [
        'TRANSFERENCIA' => 'Transferencia Bancaria',
        'CHEQUE'        => 'Cheque (usa correlativo de chequera)',
        'EFECTIVO'      => 'Efectivo (Caja)',
        'TARJETA'       => 'Tarjeta Corporativa',
        'OTRO'          => 'Otro / Compensación',
    ];

    protected $fillable = [
        'id_empresa',
        'id_proveedor',
        'numero_egreso',
        'fecha_pago',
        'forma_pago',
        'id_cuenta_bancaria',
        'id_movimiento_banco',
        'numero_cheque_ref',
        'monto_total',
        'monto_banco',
        'monto_retenciones',
        'observaciones',
        'estado',
        'id_asiento',
        'registrado_por',
        'anulado_por',
        'motivo_anulacion',
        'anulado_at',
    ];

    protected $casts = [
        'fecha_pago'        => 'date',
        'anulado_at'        => 'datetime',
        'monto_total'       => 'float',
        'monto_banco'       => 'float',
        'monto_retenciones' => 'float',
    ];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function cuentaBancaria()
    {
        return $this->belongsTo(BancoCuenta::class, 'id_cuenta_bancaria', 'id_cuenta_bancaria');
    }

    public function movimientoBanco()
    {
        return $this->belongsTo(BancoMovimiento::class, 'id_movimiento_banco', 'id_movimiento');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'registrado_por', 'id_usuario');
    }

    public function anulador()
    {
        return $this->belongsTo(Usuario::class, 'anulado_por', 'id_usuario');
    }

    public function detalles()
    {
        return $this->hasMany(CxpPagoDetalle::class, 'id_pago_cxp', 'id_pago_cxp');
    }

    public function getFormaPagoTextoAttribute(): string
    {
        return self::FORMAS_PAGO[$this->forma_pago] ?? (string) $this->forma_pago;
    }
}
