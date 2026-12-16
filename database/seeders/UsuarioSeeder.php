<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Cinco usuarios, uno por rol, con la clave «password».
 * Nota: el hash del script ($2y$12$92IX…) no corresponde a «password»; aquí se genera con Hash::make.
 */
class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $hash = Hash::make('password');

        DB::table('usuario')->insert([
            ['id' => 1, 'nombre' => 'Ana Gerente',   'email' => 'gerencia@csg.test', 'password_hash' => $hash, 'rol' => 'GERENCIA'],
            ['id' => 2, 'nombre' => 'Pedro Caja',    'email' => 'caja@csg.test',     'password_hash' => $hash, 'rol' => 'CAJERO'],
            ['id' => 3, 'nombre' => 'Luis Almacén',  'email' => 'almacen@csg.test',  'password_hash' => $hash, 'rol' => 'ALMACEN'],
            ['id' => 4, 'nombre' => 'Ramón Técnico', 'email' => 'tecnico@csg.test',  'password_hash' => $hash, 'rol' => 'TECNICO'],
            ['id' => 5, 'nombre' => 'Yanet Ventas',  'email' => 'ventas@csg.test',   'password_hash' => $hash, 'rol' => 'VENDEDOR'],
        ]);
    }
}
