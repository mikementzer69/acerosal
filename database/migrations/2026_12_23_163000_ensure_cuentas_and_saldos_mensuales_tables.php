<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cuentas')) {
            Schema::create('cuentas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('idEmpresa')->index();
                $table->string('codigo', 30);
                $table->string('nombre');
                $table->enum('tipo', [
                    'activo',
                    'pasivo',
                    'patrimonio',
                    'ingreso',
                    'costo',
                    'gasto',
                    'cierre',
                ]);
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->boolean('es_movimiento')->default(true);
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->unique(['idEmpresa', 'codigo'], 'uq_cuentas_empresa_codigo');
                $table->foreign('parent_id')
                    ->references('id')
                    ->on('cuentas')
                    ->onDelete('set null');
            });
        } else {
            if (!Schema::hasColumn('cuentas', 'idEmpresa')) {
                Schema::table('cuentas', function (Blueprint $table) {
                    $table->unsignedBigInteger('idEmpresa')->default(1)->after('id')->index();
                });
            }
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `cuentas` MODIFY `tipo` ENUM('activo','pasivo','patrimonio','ingreso','costo','gasto','cierre') NOT NULL");
            }
        }

        if (!Schema::hasTable('saldos_mensuales')) {
            Schema::create('saldos_mensuales', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('idEmpresa');
                $table->unsignedBigInteger('cuenta_id');
                $table->integer('anio');
                $table->integer('mes');

                $table->decimal('saldo_inicial', 14, 2)->default(0);
                $table->decimal('total_debe', 14, 2)->default(0);
                $table->decimal('total_haber', 14, 2)->default(0);
                $table->decimal('saldo_final', 14, 2)->default(0);

                $table->timestamps();

                $table->unique(['idEmpresa', 'cuenta_id', 'anio', 'mes'], 'idx_saldos_emp_cta_mes');
            });
        }
    }

    public function down(): void
    {
        // No se eliminan tablas contables en rollback por seguridad
    }
};
