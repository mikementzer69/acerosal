<?php

namespace App\Models\Bancos;

use App\Models\Inventario\Usuario;
use Illuminate\Database\Eloquent\Model;

class BancoConciliacion extends Model
{
    protected $table = 'bancos_conciliaciones';
    protected $primaryKey = 'id_conciliacion';

    protected $fillable = [
        'id_empresa',
        'id_cuenta_bancaria',
        'anio',
        'mes',
        'fecha_corte',
        'saldo_banco_extracto',
        'depositos_transito',
        'cheques_transito',
        'saldo_libros',
        'diferencia',
        'estado',
        'observaciones',
        'creado_por',
        'cerrado_por',
        'cerrado_at',
    ];

    protected $casts = [
        'anio'                 => 'integer',
        'mes'                  => 'integer',
        'fecha_corte'          => 'date',
        'cerrado_at'           => 'datetime',
        'saldo_banco_extracto' => 'float',
        'depositos_transito'   => 'float',
        'cheques_transito'     => 'float',
        'saldo_libros'         => 'float',
        'diferencia'           => 'float',
    ];

    public function cuentaBancaria()
    {
        return $this->belongsTo(BancoCuenta::class, 'id_cuenta_bancaria', 'id_cuenta_bancaria');
    }

    public function movimientos()
    {
        return $this->hasMany(BancoMovimiento::class, 'id_conciliacion', 'id_conciliacion');
    }

    public function creador()
    {
        return $this->belongsTo(Usuario::class, 'creado_por', 'id_usuario');
    }

    public function cerrador()
    {
        return $this->belongsTo(Usuario::class, 'cerrado_por', 'id_usuario');
    }

    public function getPeriodoTextoAttribute(): string
    {
        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
        return ($meses[$this->mes] ?? $this->mes) . ' ' . $this->anio;
    }
}
