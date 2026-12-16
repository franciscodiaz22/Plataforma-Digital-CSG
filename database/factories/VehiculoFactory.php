<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\TipoVehiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Vehiculo> */
class VehiculoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cliente_id' => Cliente::factory(),
            'tipo_vehiculo_id' => TipoVehiculo::factory(),
            'placa' => fake()->unique()->bothify('?######'),
            'marca' => 'Toyota',
            'modelo' => 'Corolla',
        ];
    }
}
