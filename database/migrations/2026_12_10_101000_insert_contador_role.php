<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Inserta el rol "Contador" si aún no existe.
     */
    public function up(): void
    {
        $existe = DB::table('roles')
            ->whereRaw('UPPER(TRIM(name)) = ?', ['CONTADOR'])
            ->exists();

        if (!$existe) {
            DB::table('roles')->insert([
                'name'       => 'Contador',
                'inactivo'   => 0,
                'guard_name' => 'Contador con acceso a Cuentas por Cobrar, Contabilidad e IVA',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('roles')
                ->whereRaw('UPPER(TRIM(name)) = ?', ['CONTADOR'])
                ->update(['inactivo' => 0, 'updated_at' => now()]);
        }
    }

    /**
     * Revierte la inserción del rol "Contador" si no tiene usuarios asignados.
     */
    public function down(): void
    {
        $rol = DB::table('roles')
            ->whereRaw('UPPER(TRIM(name)) = ?', ['CONTADOR'])
            ->first();

        if ($rol) {
            $tieneUsuarios = DB::table('usuarios')->where('id_rol', $rol->id_rol)->exists();
            if (!$tieneUsuarios) {
                DB::table('roles')->where('id_rol', $rol->id_rol)->delete();
            }
        }
    }
};
