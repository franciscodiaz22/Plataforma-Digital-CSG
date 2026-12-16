<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Gomas nuevas y repuestos: se controlan por cantidad. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producto', function (Blueprint $table) {
            $table->increments('id');
            $table->enum('tipo', ['GOMA_NUEVA', 'REPUESTO']);
            $table->string('descripcion', 120);
            $table->string('marca', 40)->nullable();
            $table->unsignedInteger('medida_id')->nullable(); // obligatoria si es goma
            $table->decimal('costo', 10, 2);
            $table->decimal('precio', 10, 2);
            $table->integer('existencia')->default(0);
            $table->integer('existencia_minima')->default(0);
            $table->boolean('publicado_portal')->default(true); // visible en «Encuentra tu Medida»
            $table->boolean('activo')->default(true);
            $table->foreign('medida_id', 'fk_prod_medida')->references('id')->on('medida');
        });

        DB::statement('ALTER TABLE producto ADD CONSTRAINT ck_prod_costo CHECK (costo >= 0)');
        DB::statement('ALTER TABLE producto ADD CONSTRAINT ck_prod_precio CHECK (precio >= 0)');
        DB::statement('ALTER TABLE producto ADD CONSTRAINT ck_prod_existencia CHECK (existencia >= 0)');
        DB::statement('ALTER TABLE producto ADD CONSTRAINT ck_prod_minima CHECK (existencia_minima >= 0)');
        DB::statement("ALTER TABLE producto ADD CONSTRAINT ck_prod_goma CHECK (tipo = 'REPUESTO' OR medida_id IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('producto');
    }
};
