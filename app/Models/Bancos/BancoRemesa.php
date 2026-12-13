<?php

namespace App\Models\Bancos;

use App\Models\Cxc\CxcPago;
use App\Models\Inventario\Usuario;
use Illuminate\Database\Eloquent\Model;

class BancoRemesa extends Model
{
    protected $table = 'bancos_remesas';
    protected $primaryKey = 'id_remesa';

    protected $fillable = [
        'id_empresa',
        'numero_remesa',
        'id_cuenta_origen',
        'id_cuenta_destino',
        'fecha_remesa',
        'numero_boleta',
        'monto_total',
        'cantidad_recibos',
        'id_movimiento_egreso',
        'id_movimiento_ingreso',
        'observaciones',
        'estado',
        'registrado_por',
    ];

    protected $casts = [
        'fecha_remesa'     => 'date',
        'monto_total'      => 'float',
        'cantidad_recibos' => 'integer',
    ];

    public function cuentaOrigen()
    {
        return $this->belongsTo(BancoCuenta::class, 'id_cuenta_origen', 'id_cuenta_bancaria');
    }

    public function cuentaDestino()
    {
        return $this->belongsTo(BancoCuenta::class, 'id_cuenta_destino', 'id_cuenta_bancaria');
    }

    public function recibosCxc()
    {
        return $this->hasMany(CxcPago::class, 'id_remesa', 'id_remesa');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'registrado_por', 'id_usuario');
    }
}
