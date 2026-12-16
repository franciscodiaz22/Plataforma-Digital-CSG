<?php

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Las pruebas usan MySQL (base csg_gestion_test): las CHECK, las vistas y los
| índices únicos del esquema son parte de lo que se prueba.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

/** Usuario sembrado por rol (uno por rol en UsuarioSeeder). */
function usuario(Rol $rol): Usuario
{
    return Usuario::where('rol', $rol)->firstOrFail();
}

/** Línea para VentaService / CotizacionService. */
function linea(string $tipo, int $id, int $cantidad, float $precio): array
{
    return ['tipo' => $tipo, 'id' => $id, 'cantidad' => $cantidad, 'precio_unitario' => $precio];
}
