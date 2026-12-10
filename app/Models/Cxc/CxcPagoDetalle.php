<?php

namespace App\Models\Cxc;

use Illuminate\Database\Eloquent\Model;

class CxcPagoDetalle extends Model
{
    protected $table = 'cxc_pago_detalles';
    protected $primaryKey = 'id_pago_detalle';

    public const TIPOS_APLICACION = [
        'ABONO'           => 'Abono a Capital / Factura',
        'RETENCION_1_IVA' => 'Retención 1% IVA (Gran Contribuyente)',
        'DESCUENTO'       => 'Descuento / Ajuste Pronto Pago',
    ];

    protected $fillable = [
        'id_pago',
        'id_cxc',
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
        return $this->belongsTo(CxcPago::class, 'id_pago', 'id_pago');
    }

    public function cuenta()
    {
        return $this->belongsTo(CxcCuenta::class, 'id_cxc', 'id_cxc');
    }
}
