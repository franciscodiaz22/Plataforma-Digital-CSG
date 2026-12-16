<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Producto;
use App\Models\Usuario;

/** Gerencia pasa siempre (Gate::before en AppServiceProvider). */
class ProductoPolicy
{
    public function viewAny(Usuario $u): bool
    {
        return true;
    }

    public function create(Usuario $u): bool
    {
        return $u->tieneRol(Rol::ALMACEN);
    }

    public function update(Usuario $u, Producto $producto): bool
    {
        return $u->tieneRol(Rol::ALMACEN);
    }
}
