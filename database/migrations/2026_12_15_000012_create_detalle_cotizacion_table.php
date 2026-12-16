<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_cotizacion', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('cotizacion_id');
            $table->unsignedInteger('producto_id')->nullable();
            $table->unsignedInteger('goma_usada_id')->nullable();
            $table->unsignedInteger('servicio_id')->nullable();
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario', 10, 2);
            $table->foreign('cotizacion_id', 'fk_dc_cot')->references('id')->on('cotizacion')->cascadeOnDelete();
            $table->foreign('producto_id', 'fk_dc_producto')->references('id')->on('producto');
            $table->foreign('goma_usada_id', 'fk_dc_usada')->references('id')->on('goma_usada');
            $table->foreign('servicio_id', 'fk_dc_servicio')->references('id')->on('servicio');
        });

        DB::statement('ALTER TABLE detalle_cotizacion ADD CONSTRAINT ck_dc_cantidad CHECK (cantidad > 0)');
        DB::statement('ALTER TABLE detalle_cotizacion ADD CONSTRAINT ck_dc_precio CHECK (precio_unitario >= 0)');
        // cada línea es exactamente un producto, una goma usada o un servicio
        DB::statement('ALTER TABLE detalle_cotizacion ADD CONSTRAINT ck_dc_linea CHECK ((producto_id IS NOT NULL) + (goma_usada_id IS NOT NULL) + (servicio_id IS NOT NULL) = 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_cotizacion');
    }
};
