<?php

namespace App\Models\Cxc;

use App\Models\Inventario\Cliente;
use App\Models\Inventario\Usuario;
use Illuminate\Database\Eloquent\Model;

class CxcMovimiento extends Model
{
    protected $table = 'cxc_movimientos';
    protected $primaryKey = 'id_movimiento';

    protected $fillable = [
        'id_empresa',
        'id_cliente',
        'id_cxc',
        'id_pago',
        'fecha',
        'tipo_movimiento',
        'referencia',
        'dte_referencia_uuid',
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

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function cuenta()
    {
        return $this->belongsTo(CxcCuenta::class, 'id_cxc', 'id_cxc');
    }

    public function pago()
    {
        return $this->belongsTo(CxcPago::class, 'id_pago', 'id_pago');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
