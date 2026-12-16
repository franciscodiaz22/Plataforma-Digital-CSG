<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedidaSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('medida')->insert([
            ['id' => 1, 'ancho' => 205, 'perfil' => 55, 'rin' => 16],
            ['id' => 2, 'ancho' => 265, 'perfil' => 70, 'rin' => 16],
            ['id' => 3, 'ancho' => 235, 'perfil' => 75, 'rin' => 15],
            ['id' => 4, 'ancho' => 185, 'perfil' => 65, 'rin' => 14],
        ]);
    }
}
