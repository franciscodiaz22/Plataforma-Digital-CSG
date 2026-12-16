<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Venta;
use App\Models\Usuario;

/** Gerencia pasa siempre (Gate::before en AppServiceProvider). */
class VentaPolicy
{
    public function viewAny(Usuario $u): bool
    {
        return $u->tieneRol(Rol::CAJERO);
    }

    public function create(Usuario $u): bool
    {
        return $u->tieneRol(Rol::CAJERO);
    }

    public function cobrar(Usuario $u, Venta $venta): bool
    {
        return $u->tieneRol(Rol::CAJERO);
    }

    public function emitirEcf(Usuario $u, Venta $venta): bool
    {
        return $u->tieneRol(Rol::CAJERO);
    }

    /** Solo gerencia (Gate::before). */
    public function anular(Usuario $u, Venta $venta): bool
    {
        return false;
    }
}
