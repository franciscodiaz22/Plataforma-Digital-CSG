<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Usuario;

/** Gerencia pasa siempre (Gate::before en AppServiceProvider). */
class UsuarioPolicy
{
    /** Gestión de usuarios. Solo gerencia. */
    public function viewAny(Usuario $u): bool
    {
        return false;
    }

    public function update(Usuario $u, Usuario $otro): bool
    {
        return false;
    }
}
