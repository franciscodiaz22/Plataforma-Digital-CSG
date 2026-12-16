<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Los INSERT del final de csg_gestion_mysql8.sql, tal cual. */
class DatosPruebaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('cliente')->insert([
            ['id' => 1, 'tipo' => 'PERSONA', 'nombre' => 'Carlos Jiménez',         'rnc_cedula' => null,        'telefono' => '809-555-0201', 'email' => null],
            ['id' => 2, 'tipo' => 'EMPRESA', 'nombre' => 'Transporte Rivas SRL',   'rnc_cedula' => '131000045', 'telefono' => '809-555-0202', 'email' => 'compras@rivas.test'],
            ['id' => 3, 'tipo' => 'EMPRESA', 'nombre' => 'Distribuidora Norte SA', 'rnc_cedula' => '131000046', 'telefono' => '809-555-0203', 'email' => 'flota@norte.test'],
        ]);

        DB::table('plan_flota')->insert([
            ['cliente_id' => 2, 'descuento_pct' => 10.00, 'limite_credito' => 150000.00, 'dias_credito' => 30, 'fecha_inicio' => '2026-11-01'],
            ['cliente_id' => 3, 'descuento_pct' => 8.00,  'limite_credito' => 100000.00, 'dias_credito' => 15, 'fecha_inicio' => '2026-11-15'],
            ['cliente_id' => 1, 'descuento_pct' => 0.00,  'limite_credito' => 0.00,      'dias_credito' => 0,  'fecha_inicio' => '2026-12-01'],
        ]);

        DB::table('vehiculo')->insert([
            ['id' => 1, 'cliente_id' => 1, 'tipo_vehiculo_id' => 2, 'placa' => 'A123456', 'marca' => 'Toyota',  'modelo' => 'Corolla'],
            ['id' => 2, 'cliente_id' => 2, 'tipo_vehiculo_id' => 4, 'placa' => 'L456789', 'marca' => 'Isuzu',   'modelo' => 'NPR'],
            ['id' => 3, 'cliente_id' => 2, 'tipo_vehiculo_id' => 3, 'placa' => 'G234567', 'marca' => 'Hyundai', 'modelo' => 'Tucson'],
            ['id' => 4, 'cliente_id' => 3, 'tipo_vehiculo_id' => 4, 'placa' => 'L998877', 'marca' => 'Hino',    'modelo' => '300'],
        ]);

        $p = fn ($id, $tipo, $desc, $marca, $medida, $costo, $precio, $ex, $min) => compact('id', 'tipo') + [
            'descripcion' => $desc, 'marca' => $marca, 'medida_id' => $medida, 'costo' => $costo,
            'precio' => $precio, 'existencia' => $ex, 'existencia_minima' => $min,
        ];
        DB::table('producto')->insert([
            $p(1, 'GOMA_NUEVA', 'Goma 205/55R16', 'Firestone', 1, 4200, 5500, 8, 4),
            $p(2, 'GOMA_NUEVA', 'Goma 265/70R16', 'Goodyear', 2, 6800, 8900, 4, 2),
            $p(3, 'GOMA_NUEVA', 'Goma 235/75R15', 'Bridgestone', 3, 9800, 12500, 6, 4),
            $p(4, 'REPUESTO', 'Válvula de aire TR-413', null, null, 15, 50, 100, 30),
        ]);

        $g = fn ($id, $qr, $medida, $marca, $vida, $precio, $ubic, $estado, $fecha) => [
            'id' => $id, 'codigo_qr' => $qr, 'medida_id' => $medida, 'marca' => $marca, 'vida_restante_pct' => $vida,
            'precio' => $precio, 'ubicacion' => $ubic, 'estado' => $estado, 'fecha_ingreso' => $fecha,
        ];
        DB::table('goma_usada')->insert([
            $g(1, 'CSG-000101', 1, 'Michelin', 70, 2200, 'Fila A-2', 'DISPONIBLE', '2026-12-01'),
            $g(2, 'CSG-000102', 1, 'Firestone', 55, 1800, 'Fila A-2', 'VENDIDA', '2026-12-01'),
            $g(3, 'CSG-000103', 4, 'Hankook', 60, 1500, 'Fila B-1', 'RESERVADA', '2026-12-03'),
            $g(4, 'CSG-000104', 2, 'Goodyear', 40, 2500, 'Fila C-4', 'DISPONIBLE', '2026-12-05'),
        ]);

        DB::table('cotizacion')->insert([
            ['id' => 1, 'cliente_id' => 1,    'vendedor_id' => 5, 'fecha' => '2026-12-10 09:15:00', 'vence' => '2026-12-17', 'estado' => 'CONVERTIDA'],
            ['id' => 2, 'cliente_id' => 2,    'vendedor_id' => 5, 'fecha' => '2026-12-11 10:00:00', 'vence' => '2026-12-18', 'estado' => 'ABIERTA'],
            ['id' => 3, 'cliente_id' => null, 'vendedor_id' => 5, 'fecha' => '2026-12-12 16:30:00', 'vence' => '2026-12-19', 'estado' => 'ABIERTA'],
        ]);

        $l = fn ($padre, $campo, $prod, $usada, $serv, $cant, $precio, $extra = []) => [
            $campo => $padre, 'producto_id' => $prod, 'goma_usada_id' => $usada, 'servicio_id' => $serv,
            'cantidad' => $cant, 'precio_unitario' => $precio,
        ] + $extra;

        DB::table('detalle_cotizacion')->insert([
            $l(1, 'cotizacion_id', 1, null, null, 2, 5500),
            $l(1, 'cotizacion_id', null, null, 2, 2, 150),
            $l(2, 'cotizacion_id', 3, null, null, 6, 12500),
            $l(3, 'cotizacion_id', null, 3, null, 1, 1500),
        ]);

        DB::table('venta')->insert([
            ['id' => 1, 'cliente_id' => 1,    'vehiculo_id' => 1,    'cotizacion_id' => 1,    'cajero_id' => 2, 'tecnico_id' => 4,    'fecha' => '2026-12-10 11:00:00', 'condicion' => 'CONTADO', 'estado' => 'PAGADA'],
            ['id' => 2, 'cliente_id' => null, 'vehiculo_id' => null, 'cotizacion_id' => null, 'cajero_id' => 2, 'tecnico_id' => 4,    'fecha' => '2026-12-12 08:40:00', 'condicion' => 'CONTADO', 'estado' => 'PAGADA'],
            ['id' => 3, 'cliente_id' => 2,    'vehiculo_id' => 2,    'cotizacion_id' => null, 'cajero_id' => 2, 'tecnico_id' => 4,    'fecha' => '2026-12-14 14:20:00', 'condicion' => 'CREDITO', 'estado' => 'ABIERTA'],
            ['id' => 4, 'cliente_id' => 3,    'vehiculo_id' => 4,    'cotizacion_id' => null, 'cajero_id' => 2, 'tecnico_id' => null, 'fecha' => '2026-12-15 09:05:00', 'condicion' => 'CREDITO', 'estado' => 'ABIERTA'],
            ['id' => 5, 'cliente_id' => 2,    'vehiculo_id' => 3,    'cotizacion_id' => null, 'cajero_id' => 2, 'tecnico_id' => 4,    'fecha' => '2026-11-20 10:10:00', 'condicion' => 'CREDITO', 'estado' => 'PAGADA'],
        ]);

        DB::table('detalle_venta')->insert([
            $l(1, 'venta_id', 1, null, null, 2, 5500, ['descuento' => 0]),
            $l(1, 'venta_id', null, null, 2, 2, 150, ['descuento' => 0]),
            $l(2, 'venta_id', null, 2, null, 1, 1800, ['descuento' => 0]),
            $l(2, 'venta_id', null, null, 1, 1, 200, ['descuento' => 0]),
            $l(3, 'venta_id', 2, null, null, 2, 8900, ['descuento' => 1780]),
            $l(3, 'venta_id', null, null, 2, 2, 600, ['descuento' => 0]),
            $l(4, 'venta_id', 4, null, null, 10, 50, ['descuento' => 40]),
            $l(5, 'venta_id', null, null, 3, 4, 300, ['descuento' => 0]),
        ]);

        DB::table('pago')->insert([
            ['venta_id' => 1, 'metodo' => 'TARJETA',       'monto' => 11300, 'fecha' => '2026-12-10 11:05:00'],
            ['venta_id' => 2, 'metodo' => 'EFECTIVO',      'monto' => 2000,  'fecha' => '2026-12-12 08:45:00'],
            ['venta_id' => 3, 'metodo' => 'TRANSFERENCIA', 'monto' => 5000,  'fecha' => '2026-12-14 14:30:00'],
            ['venta_id' => 5, 'metodo' => 'TRANSFERENCIA', 'monto' => 1200,  'fecha' => '2026-12-05 15:00:00'],
        ]);

        DB::table('comprobante_ecf')->insert([
            ['venta_id' => 1, 'tipo_ecf' => 'E32', 'encf' => 'E320000000001', 'estado' => 'ACEPTADO',  'intentos' => 1, 'track_id' => 'TRK-0001', 'fecha_envio' => '2026-12-10 11:05:30'],
            ['venta_id' => 2, 'tipo_ecf' => 'E32', 'encf' => 'E320000000002', 'estado' => 'ACEPTADO',  'intentos' => 2, 'track_id' => 'TRK-0002', 'fecha_envio' => '2026-12-12 08:47:10'],
            ['venta_id' => 3, 'tipo_ecf' => 'E31', 'encf' => 'E310000000001', 'estado' => 'PENDIENTE', 'intentos' => 0, 'track_id' => null,       'fecha_envio' => null],
        ]);

        DB::table('cuenta_por_cobrar')->insert([
            ['venta_id' => 3, 'cliente_id' => 2, 'monto' => 12220, 'vence' => '2027-01-13', 'estado' => 'PENDIENTE'],
            ['venta_id' => 4, 'cliente_id' => 3, 'monto' => 460,   'vence' => '2026-12-30', 'estado' => 'PENDIENTE'],
            ['venta_id' => 5, 'cliente_id' => 2, 'monto' => 1200,  'vence' => '2026-12-20', 'estado' => 'SALDADA'],
        ]);

        DB::table('movimiento_inventario')->insert([
            ['producto_id' => 1,    'goma_usada_id' => null, 'usuario_id' => 3, 'venta_id' => null, 'tipo' => 'ENTRADA', 'cantidad' => 10, 'fecha' => '2026-12-01 08:00:00', 'nota' => 'Compra a suplidor'],
            ['producto_id' => 1,    'goma_usada_id' => null, 'usuario_id' => 2, 'venta_id' => 1,    'tipo' => 'SALIDA',  'cantidad' => -2, 'fecha' => '2026-12-10 11:00:00', 'nota' => 'Venta 1'],
            ['producto_id' => null, 'goma_usada_id' => 2,    'usuario_id' => 2, 'venta_id' => 2,    'tipo' => 'SALIDA',  'cantidad' => -1, 'fecha' => '2026-12-12 08:40:00', 'nota' => 'Goma usada CSG-000102 vendida'],
            ['producto_id' => 2,    'goma_usada_id' => null, 'usuario_id' => 2, 'venta_id' => 3,    'tipo' => 'SALIDA',  'cantidad' => -2, 'fecha' => '2026-12-14 14:20:00', 'nota' => 'Venta a crédito, flota Rivas'],
        ]);
    }
}
