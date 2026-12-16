<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\TipoVehiculo> */
class TipoVehiculoFactory extends Factory
{
    public function definition(): array
    {
        return ['nombre' => fake()->unique()->word()];
    }
}
