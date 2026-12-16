<?php

namespace Database\Factories;

use App\Enums\Rol;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<\App\Models\Usuario> */
class UsuarioFactory extends Factory
{
    protected static ?string $hash = null;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => static::$hash ??= Hash::make('password'),
            'rol' => Rol::CAJERO,
            'activo' => true,
        ];
    }

    public function rol(Rol $rol): static
    {
        return $this->state(['rol' => $rol]);
    }
}
