<?php

namespace App\Enums;

/** venta.condicion */
enum CondicionVenta: string
{
    case CONTADO = 'CONTADO';
    case CREDITO = 'CREDITO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::CONTADO => 'Contado',
            self::CREDITO => 'Crédito',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::CONTADO => 'gris',
            self::CREDITO => 'azul',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
