<?php

namespace App\Enums;

/** producto.tipo */
enum TipoProducto: string
{
    case GOMA_NUEVA = 'GOMA_NUEVA';
    case REPUESTO = 'REPUESTO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::GOMA_NUEVA => 'Goma nueva',
            self::REPUESTO => 'Repuesto',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::GOMA_NUEVA => 'azul',
            self::REPUESTO => 'gris',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
