<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cliente', function (Blueprint $table) {
            $table->increments('id');
            $table->enum('tipo', ['PERSONA', 'EMPRESA'])->default('PERSONA');
            $table->string('nombre', 120);
            $table->string('rnc_cedula', 15)->nullable()->unique(); // obligatorio solo para crédito fiscal
            $table->string('telefono', 20);
            $table->string('email', 120)->nullable();
            $table->timestamp('creado_en')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente');
    }
};
