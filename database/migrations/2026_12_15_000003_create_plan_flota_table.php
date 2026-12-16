<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_flota', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('cliente_id')->unique(); // un plan por cliente (1:1)
            $table->decimal('descuento_pct', 5, 2)->default(0);
            $table->decimal('limite_credito', 12, 2)->default(0);
            $table->unsignedSmallInteger('dias_credito')->default(30);
            $table->date('fecha_inicio');
            $table->boolean('activo')->default(true);
            $table->foreign('cliente_id', 'fk_plan_cliente')->references('id')->on('cliente');
        });

        DB::statement('ALTER TABLE plan_flota ADD CONSTRAINT ck_plan_descuento CHECK (descuento_pct BETWEEN 0 AND 30)');
        DB::statement('ALTER TABLE plan_flota ADD CONSTRAINT ck_plan_limite CHECK (limite_credito >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_flota');
    }
};
