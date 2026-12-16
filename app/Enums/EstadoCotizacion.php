<?php

namespace App\Enums;

/** cotizacion.estado */
enum EstadoCotizacion: string
{
    case ABIERTA = 'ABIERTA';
    case CONVERTIDA = 'CONVERTIDA';
    case VENCIDA = 'VENCIDA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::ABIERTA => 'Abierta',
            self::CONVERTIDA => 'Convertida',
            self::VENCIDA => 'Vencida',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::ABIERTA => 'azul',
            self::CONVERTIDA => 'verde',
            self::VENCIDA => 'gris',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
