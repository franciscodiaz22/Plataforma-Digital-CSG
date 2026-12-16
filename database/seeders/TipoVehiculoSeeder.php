<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TipoVehiculoSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('tipo_vehiculo')->insert([
            ['id' => 1, 'nombre' => 'Motor'],
            ['id' => 2, 'nombre' => 'Carro'],
            ['id' => 3, 'nombre' => 'Jeepeta'],
            ['id' => 4, 'nombre' => 'Camión'],
        ]);
    }
}
