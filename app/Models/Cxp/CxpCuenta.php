<?php

namespace App\Models\Cxp;

use App\Models\Inventario\Compra;
use App\Models\Inventario\Empresa;
use App\Models\Inventario\Proveedor;
use App\Models\Inventario\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class CxpCuenta extends Model
{
    protected $table = 'cxp_cuentas';
    protected $primaryKey = 'id_cxp';

    public const TIPOS_DOCUMENTO = [
        'CCF'    => 'Crédito Fiscal (CCF)',
        'FAC'    => 'Factura Comercial',
        'IMPORT' => 'Declaración / Factura Importación',
        'RECIBO' => 'Recibo / Honorarios',
        'ND'     => 'Nota de Débito',
        'INI'    => 'Saldo Inicial Consolidado',
    ];

    public const CATEGORIAS_GASTO = [
        'Inventario / Acero'     => 'Inventario / Acero',
        'Fletes y Aduanas'       => 'Fletes y Aduanas',
        'Servicios Básicos'      => 'Servicios Básicos (Energía, Agua, Internet)',
        'Alquiler y Bodega'      => 'Alquiler y Bodega',
        'Honorarios / Servicios' => 'Honorarios / Servicios Profesionales',
        'Mantenimiento / Taller' => 'Mantenimiento / Taller / Combustible',
        'Impuestos y Tasas'      => 'Impuestos y Tasas',
        'Otros Gastos'           => 'Otros Gastos Operativos',
    ];

    protected $fillable = [
        'id_empresa',
        'id_proveedor',
        'id_compra',
        'origen',
        'tipo_documento',
        'numero_documento',
        'dte_codigo_generacion',
        'dte_numero_control',
        'dte_sello_recibido',
        'condicion_operacion',
        'fecha_emision',
        'dias_credito',
        'fecha_vencimiento',
        'categoria_gasto',
        'monto_gravado',
        'monto_exento',
        'monto_iva',
        'monto_ret_perc',
        'monto_original',
        'monto_pagado',
        'saldo_pendiente',
        'estado',
        'observaciones',
        'creado_por',
        'anulado_por',
        'motivo_anulacion',
        'anulado_at',
    ];

    protected $casts = [
        'fecha_emision'     => 'date',
        'fecha_vencimiento' => 'date',
        'anulado_at'        => 'datetime',
        'dias_credito'        => 'integer',
        'condicion_operacion' => 'integer',
        'monto_gravado'       => 'float',
        'monto_exento'        => 'float',
        'monto_iva'           => 'float',
        'monto_ret_perc'      => 'float',
        'monto_original'      => 'float',
        'monto_pagado'      => 'float',
        'saldo_pendiente'   => 'float',
    ];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor', 'id_proveedor');
    }

    public function compra()
    {
        return $this->belongsTo(Compra::class, 'id_compra', 'id_compra');
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function creador()
    {
        return $this->belongsTo(Usuario::class, 'creado_por', 'id_usuario');
    }

    public function pagoDetalles()
    {
        return $this->hasMany(CxpPagoDetalle::class, 'id_cxp', 'id_cxp');
    }

    public function diasMora(?Carbon $fechaCorte = null): int
    {
        if (in_array($this->estado, ['PAGADA', 'ANULADA'], true) || (float) $this->saldo_pendiente <= 0.004) {
            return 0;
        }
        if (!$this->fecha_vencimiento) {
            return 0;
        }
        $corte = ($fechaCorte ? $fechaCorte->copy() : now())->startOfDay();
        $venc = $this->fecha_vencimiento->copy()->startOfDay();
        return $corte->gt($venc) ? (int) $venc->diffInDays($corte) : 0;
    }

    public function estaVencida(?Carbon $fechaCorte = null): bool
    {
        return $this->diasMora($fechaCorte) > 0;
    }

    public function getTipoLabelAttribute(): string
    {
        return self::TIPOS_DOCUMENTO[$this->tipo_documento] ?? (string) $this->tipo_documento;
    }
}
