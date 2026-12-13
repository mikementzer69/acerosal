<?php

namespace App\Models\Bancos;

use App\Models\Inventario\Usuario;
use Illuminate\Database\Eloquent\Model;

class BancoMovimiento extends Model
{
    protected $table = 'bancos_movimientos';
    protected $primaryKey = 'id_movimiento';

    public const SUBTIPOS = [
        'DEPOSITO_CXC'     => 'Cobro CxC (Cliente)',
        'REMESA_INGRESO'   => 'Remesa Recibida (Desde Caja)',
        'REMESA_EGRESO'    => 'Remesa Enviada a Banco',
        'PAGO_CXP'         => 'Pago a Proveedor (CxP)',
        'CHEQUE'           => 'Cheque Emitido',
        'TRASPASO_INGRESO' => 'Traspaso Recibido (Cuenta Propia)',
        'TRASPASO_EGRESO'  => 'Traspaso Enviado (Cuenta Propia)',
        'COMISION'         => 'Comisión / Cargo Bancario',
        'NOTA_DEBITO'      => 'Nota de Débito Bancaria',
        'NOTA_CREDITO'     => 'Nota de Crédito Bancaria',
        'GASTO_DIRECTO'    => 'Gasto Operativo / Planilla / Impuestos',
        'SALDO_INICIAL'    => 'Saldo Inicial de Apertura',
        'MANUAL'           => 'Movimiento Manual',
    ];

    protected $fillable = [
        'id_empresa',
        'id_cuenta_bancaria',
        'fecha',
        'tipo',
        'subtipo',
        'numero_documento',
        'beneficiario_origen',
        'concepto',
        'monto',
        'saldo_posterior',
        'origen_modulo',
        'origen_id',
        'id_chequera',
        'estado_cheque',
        'conciliado',
        'id_conciliacion',
        'fecha_conciliacion',
        'id_asiento',
        'estado',
        'motivo_anulacion',
        'registrado_por',
        'anulado_por',
        'anulado_at',
    ];

    protected $casts = [
        'fecha'              => 'date',
        'fecha_conciliacion' => 'date',
        'anulado_at'         => 'datetime',
        'monto'              => 'float',
        'saldo_posterior'    => 'float',
        'conciliado'         => 'boolean',
    ];

    public function cuentaBancaria()
    {
        return $this->belongsTo(BancoCuenta::class, 'id_cuenta_bancaria', 'id_cuenta_bancaria');
    }

    public function chequera()
    {
        return $this->belongsTo(BancoChequera::class, 'id_chequera', 'id_chequera');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'registrado_por', 'id_usuario');
    }

    public function anulador()
    {
        return $this->belongsTo(Usuario::class, 'anulado_por', 'id_usuario');
    }

    public function getSubtipoTextoAttribute(): string
    {
        return self::SUBTIPOS[$this->subtipo] ?? (string) $this->subtipo;
    }
}
