<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asiento extends Model
{
    public const TIPOS_PARTIDA = [
        'VE'  => 'Ventas',
        'C'   => 'Compras / Retaceos',
        'CH'  => 'Cheques',
        'E'   => 'Egresos',
        'NC'  => 'Notas de Cargo',
        'RM'  => 'Remesas',
        'ABO' => 'Abonos de Clientes',
        'D'   => 'Diarios',
    ];

    public const ESTADOS = [
        'borrador',
        'aprobado',
        'anulado',
    ];

    protected $fillable = [
        'idEmpresa',
        'tipo_partida',
        'correlativo',
        'numero_partida',
        'fecha',
        'descripcion',
        'total_debe',
        'total_haber',
        'estado',
        'origen_modulo',
        'origen_id',
        'activo',
    ];

    protected $casts = [
        'fecha'       => 'date',
        'total_debe'  => 'decimal:2',
        'total_haber' => 'decimal:2',
        'activo'      => 'boolean',
    ];

    public function detalles()
    {
        return $this->hasMany(AsientoDetalle::class, 'asiento_id');
    }

    protected static function booted()
    {
        static::addGlobalScope('empresa', function ($query) {
            if (session()->has('idEmpresa') && session('idEmpresa')) {
                $query->where('idEmpresa', session('idEmpresa'));
            }
        });
    }
}
