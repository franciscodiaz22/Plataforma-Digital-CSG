<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Cliente;
use App\Models\Usuario;

/** Gerencia pasa siempre (Gate::before en AppServiceProvider). */
class ClientePolicy
{
    public function viewAny(Usuario $u): bool
    {
        return $u->tieneRol(Rol::CAJERO, Rol::VENDEDOR);
    }

    public function view(Usuario $u, Cliente $cliente): bool
    {
        return $u->tieneRol(Rol::CAJERO, Rol::VENDEDOR);
    }

    public function create(Usuario $u): bool
    {
        return $u->tieneRol(Rol::CAJERO);
    }

    public function update(Usuario $u, Cliente $cliente): bool
    {
        return $u->tieneRol(Rol::CAJERO);
    }

    /** Regla 24: corregir o anonimizar datos personales. Solo gerencia. */
    public function anonimizar(Usuario $u, Cliente $cliente): bool
    {
        return false;
    }
}
