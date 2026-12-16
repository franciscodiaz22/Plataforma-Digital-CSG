<?php

namespace App\Enums;

/** comprobante_ecf.estado */
enum EstadoEcf: string
{
    case PENDIENTE = 'PENDIENTE';
    case ENVIADO = 'ENVIADO';
    case ACEPTADO = 'ACEPTADO';
    case RECHAZADO = 'RECHAZADO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::ENVIADO => 'Enviado',
            self::ACEPTADO => 'Aceptado',
            self::RECHAZADO => 'Rechazado',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE => 'amarillo',
            self::ENVIADO => 'azul',
            self::ACEPTADO => 'verde',
            self::RECHAZADO => 'rojo',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
