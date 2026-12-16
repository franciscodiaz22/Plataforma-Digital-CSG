<?php

namespace Database\Factories;

use App\Enums\CondicionVenta;
use App\Enums\EstadoVenta;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Venta> */
class VentaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cliente_id' => null,
            'cajero_id' => Usuario::factory(),
            'fecha' => now(),
            'condicion' => CondicionVenta::CONTADO,
            'estado' => EstadoVenta::ABIERTA,
        ];
    }
}
