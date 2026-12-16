<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Comprobante fiscal electrónico, enviado por cola con reintentos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobante_ecf', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('venta_id')->unique(); // un e-CF por venta (1:1)
            $table->enum('tipo_ecf', ['E31', 'E32']);       // crédito fiscal / consumo
            $table->char('encf', 13)->nullable()->unique(); // número asignado, ej. E320000000001
            $table->enum('estado', ['PENDIENTE', 'ENVIADO', 'ACEPTADO', 'RECHAZADO'])->default('PENDIENTE');
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->string('track_id', 64)->nullable();     // identificador del proveedor
            $table->dateTime('fecha_envio')->nullable();
            $table->foreign('venta_id', 'fk_ecf_venta')->references('id')->on('venta');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobante_ecf');
    }
};
