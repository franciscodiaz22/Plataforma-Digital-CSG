<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Servicio;
use App\Models\Usuario;

/** Gerencia pasa siempre (Gate::before en AppServiceProvider). */
class ServicioPolicy
{
    /** HU-11: servicios y precios. Solo gerencia. */
    public function viewAny(Usuario $u): bool
    {
        return false;
    }

    public function update(Usuario $u, Servicio $servicio): bool
    {
        return false;
    }
}
