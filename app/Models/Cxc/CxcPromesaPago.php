<?php

namespace App\Models\Cxc;

use App\Models\Inventario\Cliente;
use App\Models\Inventario\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class CxcPromesaPago extends Model
{
    protected $table = 'cxc_promesas_pago';
    protected $primaryKey = 'id_promesa';

    public const CANALES = [
        'LLAMADA'  => 'Llamada Telefónica',
        'WHATSAPP' => 'WhatsApp / Mensaje',
        'CORREO'   => 'Correo Electrónico',
        'VISITA'   => 'Visita Presencial',
        'OTRO'     => 'Otro Medio',
    ];

    protected $fillable = [
        'id_empresa',
        'id_cxc',
        'id_cliente',
        'fecha_promesa',
        'monto_prometido',
        'monto_cumplido',
        'contacto_cliente',
        'canal',
        'observaciones',
        'estado',
        'id_pago_cumplimiento',
        'cumplida_at',
        'registrado_por',
    ];

    protected $casts = [
        'fecha_promesa'   => 'date',
        'cumplida_at'     => 'datetime',
        'monto_prometido' => 'float',
        'monto_cumplido'  => 'float',
    ];

    public function cuenta()
    {
        return $this->belongsTo(CxcCuenta::class, 'id_cxc', 'id_cxc');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'registrado_por', 'id_usuario');
    }

    public function pagoCumplimiento()
    {
        return $this->belongsTo(CxcPago::class, 'id_pago_cumplimiento', 'id_pago');
    }

    public function getMontoRestanteAttribute(): float
    {
        return round(max(0.0, (float) $this->monto_prometido - (float) $this->monto_cumplido), 2);
    }

    public function getCanalTextoAttribute(): string
    {
        return self::CANALES[$this->canal] ?? $this->canal;
    }

    /**
     * Devuelve el estado real evaluado contra la fecha de hoy (detecta INCUMPLIDA sin requerir cron).
     */
    public function estadoEfectivo(?Carbon $hoy = null): string
    {
        if (in_array($this->estado, ['CUMPLIDA', 'CANCELADA'], true)) {
            return $this->estado;
        }

        if ($this->monto_restante <= 0.004) {
            return 'CUMPLIDA';
        }

        $ref = ($hoy ?: now())->copy()->startOfDay();
        $fp = $this->fecha_promesa ? Carbon::parse($this->fecha_promesa)->startOfDay() : $ref;

        if ($fp->lt($ref)) {
            return 'INCUMPLIDA';
        }

        return $this->estado === 'PARCIAL' ? 'PARCIAL' : 'PENDIENTE';
    }

    public function getEstadoEfectivoAttribute(): string
    {
        return $this->estadoEfectivo();
    }
}
