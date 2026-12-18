<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bitacora_lotes_eliminados')) {
            Schema::create('bitacora_lotes_eliminados', function (Blueprint $table) {
                $table->bigIncrements('id_bitacora');
                $table->integer('id_empresa')->index();
                $table->integer('id_producto')->index();
                $table->string('codigo_producto', 100)->nullable();
                $table->string('descripcion_producto', 255)->nullable();
                $table->integer('id_lote')->index();
                $table->string('codigo_lote', 100);
                $table->date('fecha_ingreso_lote')->nullable();
                $table->integer('total_piezas_eliminadas')->default(0);
                $table->decimal('metros_eliminados', 12, 4)->default(0);
                $table->decimal('libras_eliminadas', 12, 4)->default(0);
                $table->longText('detalle_piezas')->nullable();
                $table->string('motivo', 500);
                $table->integer('id_usuario')->nullable()->index();
                $table->string('nombre_usuario', 150)->nullable();
                $table->string('ip_origen', 45)->nullable();
                $table->dateTime('fecha_eliminacion');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora_lotes_eliminados');
    }
};
