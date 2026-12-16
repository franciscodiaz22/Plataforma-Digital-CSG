<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('precio_servicio', function (Blueprint $table) {
            $table->unsignedInteger('servicio_id');
            $table->unsignedTinyInteger('tipo_vehiculo_id');
            $table->decimal('precio', 10, 2);
            $table->primary(['servicio_id', 'tipo_vehiculo_id']);
            $table->foreign('servicio_id', 'fk_ps_servicio')->references('id')->on('servicio');
            $table->foreign('tipo_vehiculo_id', 'fk_ps_tipo')->references('id')->on('tipo_vehiculo');
        });

        DB::statement('ALTER TABLE precio_servicio ADD CONSTRAINT ck_ps_precio CHECK (precio >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('precio_servicio');
    }
};
