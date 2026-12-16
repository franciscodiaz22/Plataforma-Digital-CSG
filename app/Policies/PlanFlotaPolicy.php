<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\PlanFlota;
use App\Models\Usuario;

/** Gerencia pasa siempre (Gate::before en AppServiceProvider). */
class PlanFlotaPolicy
{
    /** HU-09: crear el plan y cambiar descuento y crédito. Solo gerencia. */
    public function create(Usuario $u): bool
    {
        return false;
    }

    public function update(Usuario $u, PlanFlota $plan): bool
    {
        return false;
    }
}
