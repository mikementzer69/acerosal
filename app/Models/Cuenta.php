<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cuenta extends Model
{
    protected $table = 'cuentas';

    public const TIPOS = [
        'activo',
        'pasivo',
        'patrimonio',
        'ingreso',
        'costo',
        'gasto',
        'cierre',
    ];

    protected $fillable = [
        'idEmpresa',
        'codigo',
        'nombre',
        'tipo',
        'parent_id',
        'es_movimiento',
        'activo',
    ];

    protected $casts = [
        'es_movimiento' => 'boolean',
        'activo' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(Cuenta::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Cuenta::class, 'parent_id');
    }

    protected static function booted()
    {
        static::addGlobalScope('empresa', function ($query) {
            if (session()->has('idEmpresa') && session('idEmpresa')) {
                $query->where('cuentas.idEmpresa', session('idEmpresa'));
            }
        });
    }
}
