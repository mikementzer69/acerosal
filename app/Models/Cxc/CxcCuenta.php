<?php

namespace App\Models\Cxc;

use App\Models\Inventario\Cliente;
use App\Models\Inventario\Empresa;
use App\Models\Inventario\OrdenDespacho;
use App\Models\Inventario\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class CxcCuenta extends Model
{
    protected $table = 'cxc_cuentas';
    protected $primaryKey = 'id_cxc';

    public const TIPOS_DOCUMENTO = [
        '01'  => 'Factura Electrónica (FE)',
        '03'  => 'Crédito Fiscal (CCF)',
        '06'  => 'Nota de Débito (ND)',
        '11'  => 'Factura de Exportación (FEX)',
        'INI' => 'Saldo Inicial Histórico',
        'MAN' => 'Cargo Manual / Pagaré',
    ];

    protected $fillable = [
        'id_empresa',
        'id_cliente',
        'id_vendedor',
        'id_orden_despacho',
        'origen',
        'tipo_dte',
        'numero_documento',
        'dte_numero_control',
        'dte_codigo_generacion',
        'fecha_emision',
        'dias_credito',
        'fecha_vencimiento',
        'monto_gravado',
        'monto_iva',
        'monto_perc_ret',
        'monto_original',
        'monto_abonado',
        'monto_notas_credito',
        'saldo_pendiente',
        'estado',
        'observaciones',
        'creado_por',
        'anulado_por',
        'motivo_anulacion',
        'anulado_at',
    ];

    protected $casts = [
        'fecha_emision'       => 'date',
        'fecha_vencimiento'   => 'date',
        'anulado_at'          => 'datetime',
        'monto_gravado'       => 'float',
        'monto_iva'           => 'float',
        'monto_perc_ret'      => 'float',
        'monto_original'      => 'float',
        'monto_abonado'       => 'float',
        'monto_notas_credito' => 'float',
        'saldo_pendiente'     => 'float',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function vendedor()
    {
        return $this->belongsTo(Usuario::class, 'id_vendedor', 'id_usuario');
    }

    public function ordenDespacho()
    {
        return $this->belongsTo(OrdenDespacho::class, 'id_orden_despacho', 'id_orden_despacho');
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function detallesPago()
    {
        return $this->hasMany(CxcPagoDetalle::class, 'id_cxc', 'id_cxc');
    }

    public function movimientos()
    {
        return $this->hasMany(CxcMovimiento::class, 'id_cxc', 'id_cxc');
    }

    public function promesas()
    {
        return $this->hasMany(CxcPromesaPago::class, 'id_cxc', 'id_cxc');
    }

    public function promesasActivas()
    {
        return $this->hasMany(CxcPromesaPago::class, 'id_cxc', 'id_cxc')
            ->whereIn('estado', ['PENDIENTE', 'PARCIAL'])
            ->orderBy('fecha_promesa', 'asc');
    }

    /**
     * Días restantes hasta el vencimiento (negativo si ya venció).
     */
    public function diasParaVencer(?Carbon $fechaCorte = null): int
    {
        $corte = ($fechaCorte ?: now())->copy()->startOfDay();
        $venc = $this->fecha_vencimiento ? Carbon::parse($this->fecha_vencimiento)->startOfDay() : $corte;

        return (int) $corte->diffInDays($venc, false);
    }

    /**
     * Días de mora a una fecha de corte (0 si aún no vence o si ya está pagada/anulada).
     */
    public function diasMora(?Carbon $fechaCorte = null): int
    {
        if (in_array($this->estado, ['PAGADA', 'ANULADA'], true) || (float) $this->saldo_pendiente <= 0.004) {
            return 0;
        }

        $corte = ($fechaCorte ?: now())->copy()->startOfDay();
        $venc = $this->fecha_vencimiento ? Carbon::parse($this->fecha_vencimiento)->startOfDay() : $corte;

        if ($corte->lte($venc)) {
            return 0;
        }

        return (int) $venc->diffInDays($corte);
    }

    public function getDiasMoraAttribute(): int
    {
        return $this->diasMora();
    }

    public function getEstaVencidaAttribute(): bool
    {
        return $this->diasMora() > 0;
    }

    public function getTipoDteLabelAttribute(): string
    {
        return self::TIPOS_DOCUMENTO[$this->tipo_dte] ?? $this->tipo_dte;
    }
}
