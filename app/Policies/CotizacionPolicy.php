<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Cotizacion;
use App\Models\Usuario;

/** Gerencia pasa siempre (Gate::before en AppServiceProvider). */
class CotizacionPolicy
{
    public function viewAny(Usuario $u): bool
    {
        return $u->tieneRol(Rol::VENDEDOR);
    }

    public function view(Usuario $u, Cotizacion $cotizacion): bool
    {
        return $u->tieneRol(Rol::VENDEDOR, Rol::CAJERO);
    }

    public function create(Usuario $u): bool
    {
        return $u->tieneRol(Rol::VENDEDOR);
    }

    /** Convertir en venta: lo hace el cajero (HU-06). */
    public function convertir(Usuario $u, Cotizacion $cotizacion): bool
    {
        return $u->tieneRol(Rol::CAJERO);
    }
}
