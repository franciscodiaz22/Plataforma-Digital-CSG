<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venta', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('cliente_id')->nullable();          // NULL = consumidor final
            $table->unsignedInteger('vehiculo_id')->nullable();
            $table->unsignedInteger('cotizacion_id')->nullable()->unique(); // una cotización se convierte una sola vez
            $table->unsignedInteger('cajero_id');
            $table->unsignedInteger('tecnico_id')->nullable();          // quien hace el montaje o servicio
            $table->dateTime('fecha')->useCurrent();
            $table->enum('condicion', ['CONTADO', 'CREDITO'])->default('CONTADO');
            $table->enum('estado', ['ABIERTA', 'PAGADA', 'ANULADA'])->default('ABIERTA');
            $table->foreign('cliente_id', 'fk_venta_cliente')->references('id')->on('cliente');
            $table->foreign('vehiculo_id', 'fk_venta_vehiculo')->references('id')->on('vehiculo');
            $table->foreign('cotizacion_id', 'fk_venta_cot')->references('id')->on('cotizacion');
            $table->foreign('cajero_id', 'fk_venta_cajero')->references('id')->on('usuario');
            $table->foreign('tecnico_id', 'fk_venta_tecnico')->references('id')->on('usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venta');
    }
};
