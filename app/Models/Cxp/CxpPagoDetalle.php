<?php

namespace App\Models\Cxp;

use Illuminate\Database\Eloquent\Model;

class CxpPagoDetalle extends Model
{
    protected $table = 'cxp_pago_detalles';
    protected $primaryKey = 'id_pago_detalle';

    public const TIPOS_APLICACION = [
        'ABONO'             => 'Pago / Abono (Sale de Banco/Caja)',
        'RETENCION_RENTA_10'=> 'Retención Renta 10% (Servicios)',
        'RETENCION_IVA_1'   => 'Retención 1% IVA',
        'DESCUENTO'         => 'Descuento Pronto Pago',
    ];

    protected $fillable = [
        'id_pago_cxp',
        'id_cxp',
        'tipo_aplicacion',
        'saldo_anterior',
        'monto_aplicado',
        'saldo_posterior',
    ];

    protected $casts = [
        'saldo_anterior'  => 'float',
        'monto_aplicado'  => 'float',
        'saldo_posterior' => 'float',
    ];

    public function pago()
    {
        return $this->belongsTo(CxpPago::class, 'id_pago_cxp', 'id_pago_cxp');
    }

    public function cuenta()
    {
        return $this->belongsTo(CxpCuenta::class, 'id_cxp', 'id_cxp');
    }

    public function getTipoTextoAttribute(): string
    {
        return self::TIPOS_APLICACION[$this->tipo_aplicacion] ?? (string) $this->tipo_aplicacion;
    }
}
