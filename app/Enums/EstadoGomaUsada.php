<?php

namespace App\Enums;

/** goma_usada.estado */
enum EstadoGomaUsada: string
{
    case DISPONIBLE = 'DISPONIBLE';
    case RESERVADA = 'RESERVADA';
    case VENDIDA = 'VENDIDA';
    case DESCARTADA = 'DESCARTADA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'Disponible',
            self::RESERVADA => 'Reservada',
            self::VENDIDA => 'Vendida',
            self::DESCARTADA => 'Descartada',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'verde',
            self::RESERVADA => 'amarillo',
            self::VENDIDA => 'gris',
            self::DESCARTADA => 'rojo',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
