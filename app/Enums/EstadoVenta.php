<?php

namespace App\Enums;

/** venta.estado */
enum EstadoVenta: string
{
    case ABIERTA = 'ABIERTA';
    case PAGADA = 'PAGADA';
    case ANULADA = 'ANULADA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::ABIERTA => 'Abierta',
            self::PAGADA => 'Pagada',
            self::ANULADA => 'Anulada',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::ABIERTA => 'amarillo',
            self::PAGADA => 'verde',
            self::ANULADA => 'rojo',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
