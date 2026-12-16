<?php

namespace App\Models;

use App\Enums\EstadoCuentaPorCobrar;
use App\Enums\TipoCliente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cliente extends Model
{
    use HasFactory;

    protected $table = 'cliente';

    const CREATED_AT = 'creado_en';

    const UPDATED_AT = null;

    protected $fillable = ['tipo', 'nombre', 'rnc_cedula', 'telefono', 'email'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoCliente::class,
            'creado_en' => 'datetime',
        ];
    }

    public function planFlota(): HasOne
    {
        return $this->hasOne(PlanFlota::class, 'cliente_id');
    }

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'cliente_id');
    }

    public function cotizaciones(): HasMany
    {
        return $this->hasMany(Cotizacion::class, 'cliente_id');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'cliente_id');
    }

    public function cuentasPorCobrar(): HasMany
    {
        return $this->hasMany(CuentaPorCobrar::class, 'cliente_id');
    }

    /** Plan de flota activo, o null. */
    public function planActivo(): ?PlanFlota
    {
        $plan = $this->planFlota;

        return $plan && $plan->activo ? $plan : null;
    }

    /** Porcentaje de descuento de flota vigente (0 si no tiene plan activo). */
    public function descuentoFlota(): float
    {
        return (float) ($this->planActivo()?->descuento_pct ?? 0);
    }

    /**
     * Lo que el cliente debe hoy: por cada cuenta PENDIENTE, total de la venta menos lo pagado.
     * (cuenta_por_cobrar.monto guarda lo que se dio a crédito; los abonos se registran como pagos).
     */
    public function saldoPendiente(): float
    {
        return (float) $this->cuentasPorCobrar()
            ->where('estado', EstadoCuentaPorCobrar::PENDIENTE)
            ->with('venta')
            ->get()
            ->sum(fn (CuentaPorCobrar $c) => $c->saldo());
    }

    public function scopeBuscar(Builder $q, ?string $texto): Builder
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $q;
        }

        return $q->where(function (Builder $w) use ($texto) {
            $w->where('nombre', 'like', "%{$texto}%")
                ->orWhere('telefono', 'like', "%{$texto}%")
                ->orWhere('rnc_cedula', 'like', "%{$texto}%");
        });
    }
}
