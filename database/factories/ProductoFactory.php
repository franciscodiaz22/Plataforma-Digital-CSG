<?php

namespace Database\Factories;

use App\Enums\TipoProducto;
use App\Models\Medida;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Producto> */
class ProductoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tipo' => TipoProducto::GOMA_NUEVA,
            'descripcion' => 'Goma de prueba',
            'marca' => fake()->randomElement(['Firestone', 'Goodyear', 'Michelin']),
            'medida_id' => Medida::factory(),
            'costo' => 4000,
            'precio' => 5000,
            'existencia_minima' => 2,
            'publicado_portal' => true,
            'activo' => true,
        ];
    }

    public function repuesto(): static
    {
        return $this->state(['tipo' => TipoProducto::REPUESTO, 'medida_id' => null, 'descripcion' => 'Repuesto de prueba', 'precio' => 50, 'costo' => 15]);
    }

    /** existencia no es asignable en masa: se fija después de crear. */
    public function conExistencia(int $cantidad): static
    {
        return $this->afterCreating(function (Producto $p) use ($cantidad) {
            $p->existencia = $cantidad;
            $p->save();
        });
    }
}
