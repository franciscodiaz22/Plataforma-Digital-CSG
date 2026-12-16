<?php

namespace App\Livewire\Concerns;

use App\Exceptions\ReglaNegocioException;

/** Avisos (toasts) y manejo uniforme de errores de reglas de negocio. */
trait ConAvisos
{
    protected function exito(string $mensaje): void
    {
        $this->dispatch('aviso', tipo: 'exito', mensaje: $mensaje);
    }

    protected function error(string $mensaje): void
    {
        $this->dispatch('aviso', tipo: 'error', mensaje: $mensaje);
    }

    /** Ejecuta la acción; si una regla de negocio la detiene, muestra el mensaje y devuelve false. */
    protected function intentar(callable $accion): bool
    {
        try {
            $accion();

            return true;
        } catch (ReglaNegocioException $e) {
            $this->error($e->getMessage());

            return false;
        }
    }

    /** Aviso que sobrevive a una redirección. */
    protected function avisarAlRedirigir(string $mensaje, string $tipo = 'exito'): void
    {
        session()->flash($tipo, $mensaje);
    }
}
