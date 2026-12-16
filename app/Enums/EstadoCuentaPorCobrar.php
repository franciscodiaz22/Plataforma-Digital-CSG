<?php

namespace App\Enums;

/** cuenta_por_cobrar.estado */
enum EstadoCuentaPorCobrar: string
{
    case PENDIENTE = 'PENDIENTE';
    case SALDADA = 'SALDADA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::SALDADA => 'Saldada',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE => 'amarillo',
            self::SALDADA => 'verde',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
