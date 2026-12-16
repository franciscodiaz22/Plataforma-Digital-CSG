<?php

namespace Database\Factories;

use App\Enums\EstadoCotizacion;
use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Cotizacion> */
class CotizacionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cliente_id' => null,
            'vendedor_id' => Usuario::factory()->rol(Rol::VENDEDOR),
            'fecha' => now(),
            'vence' => today()->addDays(7),
            'estado' => EstadoCotizacion::ABIERTA,
        ];
    }
}
