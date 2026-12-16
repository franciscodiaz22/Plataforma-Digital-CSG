<?php

namespace App\Models;

use App\Enums\TipoMovimiento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoInventario extends Model
{
    protected $table = 'movimiento_inventario';

    public $timestamps = false;

    protected $fillable = ['producto_id', 'goma_usada_id', 'usuario_id', 'venta_id', 'tipo', 'cantidad', 'fecha', 'nota'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimiento::class,
            'cantidad' => 'integer',
            'fecha' => 'datetime',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function gomaUsada(): BelongsTo
    {
        return $this->belongsTo(GomaUsada::class, 'goma_usada_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    public function articulo(): string
    {
        return $this->producto_id
            ? ($this->producto?->nombreCompleto() ?? 'Producto')
            : ($this->gomaUsada?->descripcion() ?? 'Goma usada');
    }
}
