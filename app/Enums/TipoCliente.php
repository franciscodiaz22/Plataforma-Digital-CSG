<?php

namespace App\Enums;

/** cliente.tipo */
enum TipoCliente: string
{
    case PERSONA = 'PERSONA';
    case EMPRESA = 'EMPRESA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PERSONA => 'Persona',
            self::EMPRESA => 'Empresa',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::PERSONA => 'gris',
            self::EMPRESA => 'azul',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
