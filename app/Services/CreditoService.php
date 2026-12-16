<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Cliente;
use App\Models\Venta;
use App\Support\Formato;
use Illuminate\Support\Carbon;

class CreditoService
{
    /** Crédito que le queda al cliente: límite − saldo pendiente. */
    public function disponible(Cliente $cliente): float
    {
        $plan = $cliente->planActivo();
        if (! $plan) {
            return 0.0;
        }

        return max(0, round((float) $plan->limite_credito - $cliente->saldoPendiente(), 2));
    }

    public function puedeComprarACredito(Cliente $cliente): bool
    {
        $plan = $cliente->planActivo();

        return $plan && (float) $plan->limite_credito > 0 && $plan->dias_credito > 0;
    }

    /**
     * Regla 18: solo vende a crédito un cliente con plan de flota activo, y su saldo pendiente
     * más la nueva venta no puede pasar el límite de crédito.
     */
    public function validar(Cliente $cliente, float $monto): void
    {
        $plan = $cliente->planActivo();

        if (! $plan) {
            throw new ReglaNegocioException("{$cliente->nombre} no tiene un plan de flota activo: no puede comprar a crédito.");
        }
        if ((float) $plan->limite_credito <= 0 || $plan->dias_credito <= 0) {
            throw new ReglaNegocioException("El plan de flota de {$cliente->nombre} no tiene crédito asignado.");
        }

        $disponible = $this->disponible($cliente);
        if ($monto > $disponible + 0.005) {
            throw new ReglaNegocioException(
                'La venta ('.Formato::dinero($monto).') pasa el límite de crédito de '.$cliente->nombre
                .'. Crédito disponible: '.Formato::dinero($disponible).'.'
            );
        }
    }

    /** Regla 17: vence = fecha de la venta + días de crédito del plan. */
    public function fechaVencimiento(Venta $venta): Carbon
    {
        $dias = (int) ($venta->cliente?->planFlota?->dias_credito ?? 30);

        return $venta->fecha->copy()->startOfDay()->addDays($dias);
    }
}
