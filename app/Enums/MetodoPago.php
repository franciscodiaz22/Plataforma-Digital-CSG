<?php

namespace App\Enums;

/** pago.metodo */
enum MetodoPago: string
{
    case EFECTIVO = 'EFECTIVO';
    case TARJETA = 'TARJETA';
    case TRANSFERENCIA = 'TRANSFERENCIA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EFECTIVO => 'Efectivo',
            self::TARJETA => 'Tarjeta',
            self::TRANSFERENCIA => 'Transferencia',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::EFECTIVO => 'verde',
            self::TARJETA => 'azul',
            self::TRANSFERENCIA => 'gris',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
