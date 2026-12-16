<?php

namespace Database\Factories;

use App\Enums\TipoCliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Cliente> */
class ClienteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tipo' => TipoCliente::PERSONA,
            'nombre' => fake()->name(),
            'rnc_cedula' => null,
            'telefono' => '809-555-'.fake()->numerify('####'),
            'email' => null,
        ];
    }

    public function empresa(): static
    {
        return $this->state(fn () => [
            'tipo' => TipoCliente::EMPRESA,
            'nombre' => fake()->company(),
            'rnc_cedula' => fake()->unique()->numerify('1#########'),
        ]);
    }
}
