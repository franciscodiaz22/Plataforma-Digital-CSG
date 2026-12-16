<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cada línea es exactamente un producto, una goma usada o un servicio. */
class DetalleVenta extends Model
{
    protected $table = 'detalle_venta';

    public $timestamps = false;

    protected $fillable = ['venta_id', 'producto_id', 'goma_usada_id', 'servicio_id', 'cantidad', 'precio_unitario', 'descuento'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_unitario' => 'decimal:2',
            'descuento' => 'decimal:2',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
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
        return round((float) ($this->cantidad * $this->precio_unitario - $this->descuento), 2);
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
