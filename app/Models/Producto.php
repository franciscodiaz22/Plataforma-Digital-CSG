<?php

namespace App\Models;

use App\Enums\TipoProducto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'producto';

    public $timestamps = false;

    /** existencia no se asigna en masa: todo cambio pasa por InventarioService. */
    protected $fillable = ['tipo', 'descripcion', 'marca', 'medida_id', 'costo', 'precio', 'existencia_minima', 'publicado_portal', 'activo'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoProducto::class,
            'costo' => 'decimal:2',
            'precio' => 'decimal:2',
            'existencia' => 'integer',
            'existencia_minima' => 'integer',
            'publicado_portal' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function medida(): BelongsTo
    {
        return $this->belongsTo(Medida::class, 'medida_id');
    }

    public function detallesVenta(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'producto_id');
    }

    public function detallesCotizacion(): HasMany
    {
        return $this->hasMany(DetalleCotizacion::class, 'producto_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'producto_id');
    }

    /** Productos activos en o por debajo de su existencia mínima (HU-12). */
    public function scopeBajoMinimo(Builder $q): Builder
    {
        return $q->where('activo', true)->whereColumn('existencia', '<=', 'existencia_minima');
    }

    public function estaBajoMinimo(): bool
    {
        return $this->existencia <= $this->existencia_minima;
    }

    public function nombreCompleto(): string
    {
        return trim($this->descripcion.($this->marca ? " · {$this->marca}" : ''));
    }
}
