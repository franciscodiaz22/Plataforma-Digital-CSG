<?php

namespace App\Models;

use App\Enums\EstadoCuentaPorCobrar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CuentaPorCobrar extends Model
{
    protected $table = 'cuenta_por_cobrar';

    public $timestamps = false;

    protected $fillable = ['venta_id', 'cliente_id', 'monto', 'vence', 'estado'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoCuentaPorCobrar::class,
            'monto' => 'decimal:2',
            'vence' => 'date',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    /** Lo que falta por cobrar de la venta. */
    public function saldo(): float
    {
        if ($this->estado === EstadoCuentaPorCobrar::SALDADA) {
            return 0.0;
        }

        return $this->venta?->saldo() ?? (float) $this->monto;
    }

    public function estaVencida(): bool
    {
        return $this->estado === EstadoCuentaPorCobrar::PENDIENTE && $this->vence->isPast() && ! $this->vence->isToday();
    }
}
