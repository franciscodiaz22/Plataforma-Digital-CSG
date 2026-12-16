<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pago', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('venta_id');
            $table->enum('metodo', ['EFECTIVO', 'TARJETA', 'TRANSFERENCIA']);
            $table->decimal('monto', 12, 2);
            $table->dateTime('fecha')->useCurrent();
            $table->foreign('venta_id', 'fk_pago_venta')->references('id')->on('venta');
        });

        DB::statement('ALTER TABLE pago ADD CONSTRAINT ck_pago_monto CHECK (monto > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pago');
    }
};
