<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\PrecioServicio;

class PrecioService
{
    /** HU-11: precio de un servicio según el tipo de vehículo (null si no está definido). */
    public function precioServicio(int $servicioId, ?int $tipoVehiculoId): ?float
    {
        if (! $tipoVehiculoId) {
            return null;
        }

        $precio = PrecioServicio::query()
            ->where('servicio_id', $servicioId)
            ->where('tipo_vehiculo_id', $tipoVehiculoId)
            ->value('precio');

        return $precio === null ? null : (float) $precio;
    }

    /** Descuento de flota vigente del cliente (0 si no tiene plan activo). */
    public function porcentajeFlota(?Cliente $cliente): float
    {
        return $cliente?->descuentoFlota() ?? 0.0;
    }

    /**
     * Descuento de flota de una línea. Según los datos de prueba (regla 16) se aplica a gomas
     * y repuestos, no a servicios.
     */
    public function descuentoLinea(string $tipoLinea, int $cantidad, float $precioUnitario, float $porcentaje): float
    {
        if ($tipoLinea === 'servicio' || $porcentaje <= 0) {
            return 0.0;
        }

        return round($cantidad * $precioUnitario * $porcentaje / 100, 2);
    }
}
