<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medida', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedSmallInteger('ancho');           // 205
            $table->unsignedTinyInteger('perfil')->nullable(); // 55 (NULL en medidas de moto)
            $table->unsignedTinyInteger('rin');               // 16
            $table->unique(['ancho', 'perfil', 'rin'], 'uq_medida');
        });

        DB::statement('ALTER TABLE medida ADD CONSTRAINT ck_medida_ancho CHECK (ancho > 0)');
        DB::statement('ALTER TABLE medida ADD CONSTRAINT ck_medida_perfil CHECK (perfil > 0)');
        DB::statement('ALTER TABLE medida ADD CONSTRAINT ck_medida_rin CHECK (rin > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('medida');
    }
};
