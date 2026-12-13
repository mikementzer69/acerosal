<?php

namespace App\Models\Bancos;

use App\Models\Cuenta;
use App\Models\Inventario\Empresa;
use App\Models\Inventario\Usuario;
use Illuminate\Database\Eloquent\Model;

class BancoCuenta extends Model
{
    protected $table = 'bancos_cuentas';
    protected $primaryKey = 'id_cuenta_bancaria';

    public const TIPOS_CUENTA = [
        'CORRIENTE'    => 'Cuenta Corriente',
        'AHORRO'       => 'Cuenta de Ahorro',
        'CAJA_GENERAL' => 'Caja General (Efectivo)',
        'CAJA_CHICA'   => 'Caja Chica',
    ];

    protected $fillable = [
        'id_empresa',
        'nombre_banco',
        'numero_cuenta',
        'alias',
        'tipo_cuenta',
        'moneda',
        'titular',
        'saldo_inicial',
        'fecha_saldo_inicial',
        'saldo_actual',
        'id_cuenta_contable',
        'es_caja_defecto',
        'activa',
        'observaciones',
        'creado_por',
    ];

    protected $casts = [
        'fecha_saldo_inicial' => 'date',
        'saldo_inicial'       => 'float',
        'saldo_actual'        => 'float',
        'es_caja_defecto'     => 'boolean',
        'activa'              => 'boolean',
    ];

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'creado_por', 'id_usuario');
    }

    public function cuentaContable()
    {
        return $this->belongsTo(Cuenta::class, 'id_cuenta_contable', 'id')->withoutGlobalScopes();
    }

    public function chequeras()
    {
        return $this->hasMany(BancoChequera::class, 'id_cuenta_bancaria', 'id_cuenta_bancaria');
    }

    public function chequeraActiva()
    {
        return $this->hasOne(BancoChequera::class, 'id_cuenta_bancaria', 'id_cuenta_bancaria')
            ->where('estado', 'ACTIVA')
            ->orderBy('id_chequera', 'asc');
    }

    public function movimientos()
    {
        return $this->hasMany(BancoMovimiento::class, 'id_cuenta_bancaria', 'id_cuenta_bancaria');
    }

    public function getTipoTextoAttribute(): string
    {
        return self::TIPOS_CUENTA[$this->tipo_cuenta] ?? (string) $this->tipo_cuenta;
    }

    public function getEtiquetaSelectAttribute(): string
    {
        $nombre = $this->alias ?: $this->nombre_banco;
        return "{$nombre} — {$this->numero_cuenta} (" . $this->tipo_texto . ')';
    }

    public function esCaja(): bool
    {
        return in_array($this->tipo_cuenta, ['CAJA_GENERAL', 'CAJA_CHICA'], true);
    }
}
