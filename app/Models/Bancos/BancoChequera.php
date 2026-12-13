<?php

namespace App\Models\Bancos;

use Illuminate\Database\Eloquent\Model;

class BancoChequera extends Model
{
    protected $table = 'bancos_chequeras';
    protected $primaryKey = 'id_chequera';

    protected $fillable = [
        'id_empresa',
        'id_cuenta_bancaria',
        'serie',
        'numero_inicio',
        'numero_fin',
        'correlativo_actual',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'numero_inicio'      => 'integer',
        'numero_fin'         => 'integer',
        'correlativo_actual' => 'integer',
    ];

    public function cuentaBancaria()
    {
        return $this->belongsTo(BancoCuenta::class, 'id_cuenta_bancaria', 'id_cuenta_bancaria');
    }

    public function getDisponiblesAttribute(): int
    {
        if ($this->estado !== 'ACTIVA' || $this->correlativo_actual > $this->numero_fin) {
            return 0;
        }
        return ($this->numero_fin - $this->correlativo_actual) + 1;
    }
}
