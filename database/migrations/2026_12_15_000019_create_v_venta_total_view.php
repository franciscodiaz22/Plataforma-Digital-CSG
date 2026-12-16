<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Total de cada venta: se calcula, no se guarda (3FN). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_venta_total AS
            SELECT v.id AS venta_id,
                   SUM(d.cantidad * d.precio_unitario - d.descuento) AS total
            FROM venta v
            JOIN detalle_venta d ON d.venta_id = v.id
            GROUP BY v.id
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_venta_total');
    }
};
