<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Asegurar columnas base en asientos
        if (!Schema::hasTable('asientos')) {
            Schema::create('asientos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('idEmpresa')->index();
                $table->string('tipo_partida', 10)->default('D');
                $table->unsignedInteger('correlativo')->nullable();
                $table->string('numero_partida', 30)->nullable()->index();
                $table->date('fecha');
                $table->string('descripcion')->nullable();
                $table->decimal('total_debe', 15, 2)->default(0);
                $table->decimal('total_haber', 15, 2)->default(0);
                $table->enum('estado', ['borrador', 'aprobado', 'anulado'])->default('borrador');
                $table->string('origen_modulo', 50)->nullable();
                $table->unsignedBigInteger('origen_id')->nullable();
                $table->boolean('activo')->default(1);
                $table->timestamps();

                $table->index(['idEmpresa', 'tipo_partida', 'fecha'], 'idx_asientos_emp_tipo_fecha');
                $table->index(['idEmpresa', 'origen_modulo', 'origen_id'], 'idx_asientos_origen');
            });
        } else {
            Schema::table('asientos', function (Blueprint $table) {
                if (!Schema::hasColumn('asientos', 'idEmpresa')) {
                    $table->unsignedBigInteger('idEmpresa')->default(1)->after('id')->index();
                }
                if (!Schema::hasColumn('asientos', 'tipo_partida')) {
                    $table->string('tipo_partida', 10)->default('D')->after('idEmpresa');
                }
                if (!Schema::hasColumn('asientos', 'correlativo')) {
                    $table->unsignedInteger('correlativo')->nullable()->after('tipo_partida');
                }
                if (!Schema::hasColumn('asientos', 'numero_partida')) {
                    $table->string('numero_partida', 30)->nullable()->after('correlativo')->index();
                }
                if (!Schema::hasColumn('asientos', 'estado')) {
                    $table->enum('estado', ['borrador', 'aprobado', 'anulado'])->default('borrador')->after('total_haber');
                }
                if (!Schema::hasColumn('asientos', 'origen_modulo')) {
                    $table->string('origen_modulo', 50)->nullable()->after('estado');
                }
                if (!Schema::hasColumn('asientos', 'origen_id')) {
                    $table->unsignedBigInteger('origen_id')->nullable()->after('origen_modulo');
                }
            });
        }

        // 2. Asegurar idEmpresa en asiento_detalles
        if (Schema::hasTable('asiento_detalles') && !Schema::hasColumn('asiento_detalles', 'idEmpresa')) {
            Schema::table('asiento_detalles', function (Blueprint $table) {
                $table->unsignedBigInteger('idEmpresa')->default(1)->after('id')->index();
            });
        }

        // 3. Tabla de matriz contable parametrizable por empresa
        if (!Schema::hasTable('contabilidad_config')) {
            Schema::create('contabilidad_config', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('idEmpresa')->index();
                $table->string('modulo', 40);
                $table->string('clave', 80);
                $table->string('descripcion');
                $table->string('naturaleza', 80)->nullable();
                $table->unsignedBigInteger('cuenta_id')->nullable();
                $table->string('cuenta_codigo_sugerido', 30)->nullable();
                $table->string('notas')->nullable();
                $table->timestamps();

                $table->unique(['idEmpresa', 'clave'], 'uq_contab_config_emp_clave');
                $table->index(['idEmpresa', 'modulo'], 'idx_contab_config_emp_mod');
                $table->foreign('cuenta_id')
                    ->references('id')
                    ->on('cuentas')
                    ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        // No se eliminan tablas/columnas contables en rollback por seguridad
    }
};
