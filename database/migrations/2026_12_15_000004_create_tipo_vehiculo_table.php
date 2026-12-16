<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipo_vehiculo', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('nombre', 30)->unique(); // Motor, Carro, Jeepeta, Camión
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipo_vehiculo');
    }
};
