<?php

namespace App\Models;

use App\Enums\Rol;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $table = 'usuario';

    const CREATED_AT = 'creado_en';

    const UPDATED_AT = null;

    protected $fillable = ['nombre', 'email', 'password_hash', 'rol', 'activo'];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'rol' => Rol::class,
            'activo' => 'boolean',
            'creado_en' => 'datetime',
        ];
    }

    // --- Autenticación: la clave vive en password_hash y no hay remember_token ---

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getRememberTokenName(): string
    {
        return ''; // la tabla usuario no tiene remember_token (punto abierto 8)
    }

    // --- Roles ---

    public function tieneRol(Rol|string ...$roles): bool
    {
        foreach ($roles as $rol) {
            $valor = $rol instanceof Rol ? $rol : Rol::from($rol);
            if ($this->rol === $valor) {
                return true;
            }
        }

        return false;
    }

    public function esGerencia(): bool
    {
        return $this->rol === Rol::GERENCIA;
    }

    // --- Relaciones ---

    public function cotizaciones(): HasMany
    {
        return $this->hasMany(Cotizacion::class, 'vendedor_id');
    }

    public function ventasComoCajero(): HasMany
    {
        return $this->hasMany(Venta::class, 'cajero_id');
    }

    public function ventasComoTecnico(): HasMany
    {
        return $this->hasMany(Venta::class, 'tecnico_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'usuario_id');
    }
}
