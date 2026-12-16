<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\PlanFlota> */
class PlanFlotaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cliente_id' => Cliente::factory()->empresa(),
            'descuento_pct' => 10,
            'limite_credito' => 50000,
            'dias_credito' => 30,
            'fecha_inicio' => today(),
            'activo' => true,
        ];
    }
}
