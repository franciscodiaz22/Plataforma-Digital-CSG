<?php

namespace App\Enums;

/** comprobante_ecf.tipo_ecf: E31 crédito fiscal, E32 consumo. */
enum TipoEcf: string
{
    case E31 = 'E31';
    case E32 = 'E32';

    public function etiqueta(): string
    {
        return match ($this) {
            self::E31 => 'Crédito fiscal (E31)',
            self::E32 => 'Consumo (E32)',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::E31 => 'azul',
            self::E32 => 'gris',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
