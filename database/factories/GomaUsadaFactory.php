<?php

namespace Database\Factories;

use App\Enums\EstadoGomaUsada;
use App\Models\Medida;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\GomaUsada> */
class GomaUsadaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo_qr' => 'CSG-'.fake()->unique()->numerify('9#####'),
            'medida_id' => Medida::factory(),
            'marca' => 'Michelin',
            'vida_restante_pct' => 60,
            'precio' => 2000,
            'ubicacion' => 'Fila A-1',
            'estado' => EstadoGomaUsada::DISPONIBLE,
            'fecha_ingreso' => today(),
        ];
    }
}
