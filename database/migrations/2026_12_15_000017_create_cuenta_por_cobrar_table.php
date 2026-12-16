<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Crédito de clientes de flota. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuenta_por_cobrar', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('venta_id')->unique();
            $table->unsignedInteger('cliente_id');
            $table->decimal('monto', 12, 2);
            $table->date('vence');
            $table->enum('estado', ['PENDIENTE', 'SALDADA'])->default('PENDIENTE');
            $table->foreign('venta_id', 'fk_cxc_venta')->references('id')->on('venta');
            $table->foreign('cliente_id', 'fk_cxc_cliente')->references('id')->on('cliente');
        });

        DB::statement('ALTER TABLE cuenta_por_cobrar ADD CONSTRAINT ck_cxc_monto CHECK (monto > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cuenta_por_cobrar');
    }
};
