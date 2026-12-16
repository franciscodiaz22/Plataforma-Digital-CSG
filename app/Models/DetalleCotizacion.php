<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cada línea es exactamente un producto, una goma usada o un servicio. */
class DetalleCotizacion extends Model
{
    protected $table = 'detalle_cotizacion';

    public $timestamps = false;

    protected $fillable = ['cotizacion_id', 'producto_id', 'goma_usada_id', 'servicio_id', 'cantidad', 'precio_unitario'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_unitario' => 'decimal:2',

        ];
    }

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function gomaUsada(): BelongsTo
    {
        return $this->belongsTo(GomaUsada::class, 'goma_usada_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function subtotal(): float
    {
        return round((float) ($this->cantidad * $this->precio_unitario), 2);
    }

    /** producto | usada | servicio */
    public function tipoLinea(): string
    {
        return $this->producto_id ? 'producto' : ($this->goma_usada_id ? 'usada' : 'servicio');
    }

    public function descripcion(): string
    {
        return match ($this->tipoLinea()) {
            'producto' => $this->producto?->nombreCompleto() ?? 'Producto',
            'usada' => $this->gomaUsada?->descripcion() ?? 'Goma usada',
            default => 'Servicio: '.($this->servicio?->nombre ?? ''),
        };
    }
}
