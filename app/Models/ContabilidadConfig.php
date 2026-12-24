<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContabilidadConfig extends Model
{
    protected $table = 'contabilidad_config';

    protected $fillable = [
        'idEmpresa',
        'modulo',
        'clave',
        'descripcion',
        'naturaleza',
        'cuenta_id',
        'cuenta_codigo_sugerido',
        'notas',
    ];

    public function cuenta()
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_id');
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
