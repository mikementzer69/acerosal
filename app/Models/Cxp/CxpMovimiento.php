<?php

namespace App\Models\Cxp;

use App\Models\Inventario\Proveedor;
use App\Models\Inventario\Usuario;
use Illuminate\Database\Eloquent\Model;

class CxpMovimiento extends Model
{
    protected $table = 'cxp_movimientos';
    protected $primaryKey = 'id_movimiento';

    protected $fillable = [
        'id_empresa',
        'id_proveedor',
        'id_cxp',
        'id_pago_cxp',
        'fecha',
        'tipo_movimiento',
        'referencia',
        'cargo',
        'abono',
        'saldo_acumulado',
        'concepto',
        'id_usuario',
    ];

    protected $casts = [
        'fecha'           => 'date',
        'cargo'           => 'float',
        'abono'           => 'float',
        'saldo_acumulado' => 'float',
    ];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function cuenta()
    {
        return $this->belongsTo(CxpCuenta::class, 'id_cxp', 'id_cxp');
    }

    public function pago()
    {
        return $this->belongsTo(CxpPago::class, 'id_pago_cxp', 'id_pago_cxp');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
