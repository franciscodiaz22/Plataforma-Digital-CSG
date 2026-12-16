<?php

namespace App\Enums;

/** Roles de usuario (usuario.rol). */
enum Rol: string
{
    case CAJERO = 'CAJERO';
    case ALMACEN = 'ALMACEN';
    case TECNICO = 'TECNICO';
    case VENDEDOR = 'VENDEDOR';
    case GERENCIA = 'GERENCIA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::CAJERO => 'Cajero',
            self::ALMACEN => 'Almacén',
            self::TECNICO => 'Técnico',
            self::VENDEDOR => 'Vendedor',
            self::GERENCIA => 'Gerencia',
        };
    }

    /** Color del indicador de estado (componente x-estado). */
    public function color(): string
    {
        return match ($this) {
            self::CAJERO => 'azul',
            self::ALMACEN => 'gris',
            self::TECNICO => 'gris',
            self::VENDEDOR => 'gris',
            self::GERENCIA => 'amarillo',
        };
    }

    /** @return array<string, string> valor => etiqueta */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->etiqueta()])->all();
    }
}
