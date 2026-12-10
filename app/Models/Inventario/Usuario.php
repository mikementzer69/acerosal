<?php

namespace App\Models\Inventario;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Models\Inventario\Rol;
use App\Models\Inventario\Empresa;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';
    protected $guard_name = 'web';
    public $timestamps = false;

    public $incrementing = true;

    protected $fillable = [
        'username',
        'password',
        'nombre',
        'apellidos',
        'email',
        'celular',
        'id_rol', // 👈 ¡ESTE TIENE QUE ESTAR AQUÍ!
        'id_empresa',
        'inactivo',
    ];

    /* Scope: solo activos */
    public function scopeActivos(Builder $query)
    {
        return $query->where('inactivo', 0);
    }

    /* Relación con roles */
    public function rol()
    {
        // Enlazamos id_rol de 'usuarios' con id_rol de 'roles'
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    /* Relación con empresa / sucursal */
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }
    public function tieneRol($nombreRol)
    {
        // Verificamos si existe la relación y comparamos con 'nombre' o 'name'
        if (!$this->rol) {
            return false;
        }

        $rolActual = strtoupper($this->rol->name ?? $this->rol->nombre ?? '');
        return $rolActual === strtoupper($nombreRol);
    }

    /**
     * Devuelve el nombre del rol normalizado en mayúsculas.
     */
    public function nombreRolNormalizado(): string
    {
        return mb_strtoupper(trim((string) ($this->rol->name ?? $this->rol->nombre ?? '')), 'UTF-8');
    }

    /**
     * Rol Vendedor Supervisor: mismo menú que Vendedor, pero puede consultar
     * los reportes de Ventas Diarias (DTE) de todos los vendedores.
     */
    public function esVendedorSupervisor(): bool
    {
        $nombre = $this->nombreRolNormalizado();

        return str_contains($nombre, 'VENDEDOR') && (
            str_contains($nombre, 'SUPERVISOR')
            || str_contains($nombre, 'REPORT')
            || str_contains($nombre, 'JEFE')
        );
    }

    /**
     * Rol Vendedor estándar (id_rol = 3 o rol llamado VENDEDOR), restringido solo a sus propias ventas.
     */
    public function esVendedorRestringido(): bool
    {
        if ($this->esVendedorSupervisor()) {
            return false;
        }

        return (int) $this->id_rol === 3 || $this->nombreRolNormalizado() === 'VENDEDOR';
    }

    /**
     * Cualquier perfil de tipo Vendedor (estándar o supervisor) para restringir el menú lateral e inicio.
     */
    public function esPerfilVendedor(): bool
    {
        return $this->esVendedorRestringido() || $this->esVendedorSupervisor();
    }

    /**
     * Rol Contador: encargado de Cuentas por Cobrar, Contabilidad y Reportes de IVA.
     */
    public function esContador(): bool
    {
        $nombre = $this->nombreRolNormalizado();
        return $nombre === 'CONTADOR' || str_contains($nombre, 'CONTADOR');
    }

    /**
     * Determina quién tiene acceso al módulo de Cuentas por Cobrar:
     * Contador, Administrador (1) y Superusuario (4).
     */
    public function puedeAccederCxc(): bool
    {
        return in_array((int) $this->id_rol, [1, 4], true) || $this->esContador();
    }
}
