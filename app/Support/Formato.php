<?php

namespace App\Support;

class Formato
{
    public static function dinero(float|int|string|null $monto): string
    {
        return config('csg.negocio.moneda', 'RD$').' '.number_format((float) $monto, 2);
    }

    public static function fecha(mixed $fecha, bool $conHora = false): string
    {
        if (! $fecha) {
            return '—';
        }
        $fecha = $fecha instanceof \DateTimeInterface ? $fecha : \Illuminate\Support\Carbon::parse($fecha);

        return $fecha->format($conHora ? 'd/m/Y h:i a' : 'd/m/Y');
    }
}
