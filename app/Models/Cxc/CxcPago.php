<?php

namespace App\Models\Cxc;

use App\Models\Inventario\Cliente;
use App\Models\Inventario\Empresa;
use App\Models\Inventario\Usuario;
use Illuminate\Database\Eloquent\Model;

class CxcPago extends Model
{
    protected $table = 'cxc_pagos';
    protected $primaryKey = 'id_pago';

    public const FORMAS_PAGO = [
        '01' => 'Efectivo (Billetes y monedas)',
        '05' => 'Transferencia / Depósito Bancario',
        '04' => 'Cheque',
        '02' => 'Tarjeta Débito',
        '03' => 'Tarjeta Crédito',
        '06' => 'Giro Bancario',
        '99' => 'Comprobante Retención 1% IVA / Otro',
    ];

    protected $fillable = [
        'id_empresa',
        'id_cliente',
        'numero_recibo',
        'fecha_pago',
        'forma_pago',
        'id_cuenta_bancaria',
        'id_movimiento_banco',
        'id_remesa',
        'banco',
        'referencia',
        'monto_total',
        'observaciones',
        'registrado_por',
        'id_asiento',
        'estado',
        'motivo_anulacion',
        'anulado_por',
        'anulado_at',
    ];

    protected $casts = [
        'fecha_pago'  => 'date',
        'anulado_at'  => 'datetime',
        'monto_total' => 'float',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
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
        return $this->hasMany(CxcPagoDetalle::class, 'id_pago', 'id_pago');
    }

    public function movimientos()
    {
        return $this->hasMany(CxcMovimiento::class, 'id_pago', 'id_pago');
    }

    public function cuentaBancaria()
    {
        return $this->belongsTo(\App\Models\Bancos\BancoCuenta::class, 'id_cuenta_bancaria', 'id_cuenta_bancaria');
    }

    public function movimientoBanco()
    {
        return $this->belongsTo(\App\Models\Bancos\BancoMovimiento::class, 'id_movimiento_banco', 'id_movimiento');
    }

    public function remesa()
    {
        return $this->belongsTo(\App\Models\Bancos\BancoRemesa::class, 'id_remesa', 'id_remesa');
    }

    public function getFormaPagoTextoAttribute(): string
    {
        $cod = str_pad((string) $this->forma_pago, 2, '0', STR_PAD_LEFT);
        return self::FORMAS_PAGO[$cod] ?? (string) $this->forma_pago;
    }
}
