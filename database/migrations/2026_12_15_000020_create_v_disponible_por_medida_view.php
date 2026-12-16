<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Lo que consulta el portal en «Encuentra tu Medida» (solo existencias y precios). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_disponible_por_medida AS
            SELECT m.ancho, m.perfil, m.rin, 'NUEVA' AS condicion, p.marca, p.precio, p.existencia AS cantidad
            FROM producto p JOIN medida m ON m.id = p.medida_id
            WHERE p.tipo = 'GOMA_NUEVA' AND p.activo = 1 AND p.publicado_portal = 1 AND p.existencia > 0
            UNION ALL
            SELECT m.ancho, m.perfil, m.rin, 'USADA', g.marca, MIN(g.precio), COUNT(*)
            FROM goma_usada g JOIN medida m ON m.id = g.medida_id
            WHERE g.estado = 'DISPONIBLE'
            GROUP BY m.ancho, m.perfil, m.rin, g.marca
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_disponible_por_medida');
    }
};
