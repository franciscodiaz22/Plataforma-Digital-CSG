<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Medida> */
class MedidaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ancho' => fake()->unique()->numberBetween(145, 335),
            'perfil' => fake()->randomElement([45, 50, 55, 60, 65, 70, 75]),
            'rin' => fake()->numberBetween(13, 20),
        ];
    }
}
