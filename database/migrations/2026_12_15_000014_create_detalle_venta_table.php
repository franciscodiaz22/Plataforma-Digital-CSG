<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_venta', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('venta_id');
            $table->unsignedInteger('producto_id')->nullable();
            $table->unsignedInteger('goma_usada_id')->nullable()->unique(); // una goma usada no se vende dos veces
            $table->unsignedInteger('servicio_id')->nullable();
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->foreign('venta_id', 'fk_dv_venta')->references('id')->on('venta')->cascadeOnDelete();
            $table->foreign('producto_id', 'fk_dv_producto')->references('id')->on('producto');
            $table->foreign('goma_usada_id', 'fk_dv_usada')->references('id')->on('goma_usada');
            $table->foreign('servicio_id', 'fk_dv_servicio')->references('id')->on('servicio');
        });

        DB::statement('ALTER TABLE detalle_venta ADD CONSTRAINT ck_dv_cantidad CHECK (cantidad > 0)');
        DB::statement('ALTER TABLE detalle_venta ADD CONSTRAINT ck_dv_precio CHECK (precio_unitario >= 0)');
        DB::statement('ALTER TABLE detalle_venta ADD CONSTRAINT ck_dv_descuento CHECK (descuento >= 0)');
        DB::statement('ALTER TABLE detalle_venta ADD CONSTRAINT ck_dv_linea CHECK ((producto_id IS NOT NULL) + (goma_usada_id IS NOT NULL) + (servicio_id IS NOT NULL) = 1)');
        DB::statement('ALTER TABLE detalle_venta ADD CONSTRAINT ck_dv_usada_uno CHECK (goma_usada_id IS NULL OR cantidad = 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_venta');
    }
};
