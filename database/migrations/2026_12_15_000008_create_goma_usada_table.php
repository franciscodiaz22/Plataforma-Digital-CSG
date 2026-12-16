<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Gomas usadas: inventario serializado, una fila por goma física con su QR. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goma_usada', function (Blueprint $table) {
            $table->increments('id');
            $table->char('codigo_qr', 10)->unique(); // etiqueta pegada a la goma
            $table->unsignedInteger('medida_id');
            $table->string('marca', 40)->nullable();
            $table->unsignedTinyInteger('vida_restante_pct');
            $table->decimal('precio', 10, 2);
            $table->string('ubicacion', 20)->nullable(); // fila o estante del patio
            $table->enum('estado', ['DISPONIBLE', 'RESERVADA', 'VENDIDA', 'DESCARTADA'])->default('DISPONIBLE');
            $table->date('fecha_ingreso');
            $table->foreign('medida_id', 'fk_usada_medida')->references('id')->on('medida');
        });

        DB::statement('ALTER TABLE goma_usada ADD CONSTRAINT ck_usada_vida CHECK (vida_restante_pct BETWEEN 10 AND 100)');
        DB::statement('ALTER TABLE goma_usada ADD CONSTRAINT ck_usada_precio CHECK (precio >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('goma_usada');
    }
};
