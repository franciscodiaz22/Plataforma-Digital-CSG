<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehiculo', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('cliente_id');
            $table->unsignedTinyInteger('tipo_vehiculo_id');
            $table->string('placa', 10)->unique();
            $table->string('marca', 40)->nullable();
            $table->string('modelo', 40)->nullable();
            $table->foreign('cliente_id', 'fk_veh_cliente')->references('id')->on('cliente');
            $table->foreign('tipo_vehiculo_id', 'fk_veh_tipo')->references('id')->on('tipo_vehiculo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehiculo');
    }
};
