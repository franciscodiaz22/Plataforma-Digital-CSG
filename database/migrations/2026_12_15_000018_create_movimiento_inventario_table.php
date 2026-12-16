<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Historial de entradas, salidas y ajustes de inventario. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimiento_inventario', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('producto_id')->nullable();
            $table->unsignedInteger('goma_usada_id')->nullable();
            $table->unsignedInteger('usuario_id');
            $table->unsignedInteger('venta_id')->nullable();
            $table->enum('tipo', ['ENTRADA', 'SALIDA', 'AJUSTE']);
            $table->integer('cantidad'); // positiva entra, negativa sale
            $table->dateTime('fecha')->useCurrent();
            $table->string('nota', 150)->nullable();
            $table->foreign('producto_id', 'fk_mov_producto')->references('id')->on('producto');
            $table->foreign('goma_usada_id', 'fk_mov_usada')->references('id')->on('goma_usada');
            $table->foreign('usuario_id', 'fk_mov_usuario')->references('id')->on('usuario');
            $table->foreign('venta_id', 'fk_mov_venta')->references('id')->on('venta');
        });

        DB::statement('ALTER TABLE movimiento_inventario ADD CONSTRAINT ck_mov_cantidad CHECK (cantidad <> 0)');
        DB::statement('ALTER TABLE movimiento_inventario ADD CONSTRAINT ck_mov_item CHECK ((producto_id IS NULL) <> (goma_usada_id IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('movimiento_inventario');
    }
};
