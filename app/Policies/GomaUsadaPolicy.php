<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\GomaUsada;
use App\Models\Usuario;

/** Gerencia pasa siempre (Gate::before en AppServiceProvider). */
class GomaUsadaPolicy
{
    public function view(Usuario $u, GomaUsada $goma): bool
    {
        return true;
    }

    public function create(Usuario $u): bool
    {
        return $u->tieneRol(Rol::ALMACEN);
    }

    public function update(Usuario $u, GomaUsada $goma): bool
    {
        return $u->tieneRol(Rol::ALMACEN);
    }

    /** Agregarla a una venta o cotización. */
    public function vender(Usuario $u, GomaUsada $goma): bool
    {
        return $u->tieneRol(Rol::CAJERO, Rol::VENDEDOR);
    }
}
