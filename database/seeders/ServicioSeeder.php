<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Servicios del taller y su precio por tipo de vehículo (precio_servicio). */
class ServicioSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('servicio')->insert([
            ['id' => 1, 'nombre' => 'Parcho'],
            ['id' => 2, 'nombre' => 'Montaje'],
            ['id' => 3, 'nombre' => 'Balanceo'],
            ['id' => 4, 'nombre' => 'Alineación'],
        ]);

        $precios = [
            [1, 1, 100], [1, 2, 200], [1, 4, 500],
            [2, 2, 150], [2, 3, 200], [2, 4, 600],
            [3, 2, 250], [3, 3, 300], [4, 2, 1200],
        ];

        DB::table('precio_servicio')->insert(array_map(
            fn ($p) => ['servicio_id' => $p[0], 'tipo_vehiculo_id' => $p[1], 'precio' => $p[2]],
            $precios
        ));
    }
}
