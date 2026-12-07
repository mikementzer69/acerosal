<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Inserta el rol "Vendedor Supervisor" si aún no existe.
     */
    public function up(): void
    {
        $existe = DB::table('roles')
            ->whereRaw('UPPER(TRIM(name)) = ?', ['VENDEDOR SUPERVISOR'])
            ->exists();

        if (!$existe) {
            DB::table('roles')->insert([
                'name'       => 'Vendedor Supervisor',
                'inactivo'   => 0,
                'guard_name' => 'Vendedor con acceso a reportes de ventas de todos los vendedores',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Revierte la inserción del rol "Vendedor Supervisor" si no tiene usuarios asignados.
     */
    public function down(): void
    {
        $rol = DB::table('roles')
            ->whereRaw('UPPER(TRIM(name)) = ?', ['VENDEDOR SUPERVISOR'])
            ->first();

        if ($rol) {
            $tieneUsuarios = DB::table('usuarios')->where('id_rol', $rol->id_rol)->exists();
            if (!$tieneUsuarios) {
                DB::table('roles')->where('id_rol', $rol->id_rol)->delete();
            }
        }
    }
};
