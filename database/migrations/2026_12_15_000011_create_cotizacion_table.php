<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cotizacion', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('cliente_id')->nullable(); // puede ser un cliente sin registrar
            $table->unsignedInteger('vendedor_id');
            $table->dateTime('fecha')->useCurrent();
            $table->date('vence');
            $table->enum('estado', ['ABIERTA', 'CONVERTIDA', 'VENCIDA'])->default('ABIERTA');
            $table->foreign('cliente_id', 'fk_cot_cliente')->references('id')->on('cliente');
            $table->foreign('vendedor_id', 'fk_cot_vendedor')->references('id')->on('usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cotizacion');
    }
};
