<?php

namespace App\Models;

use App\Enums\EstadoCotizacion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cotizacion extends Model
{
    use HasFactory;

    protected $table = 'cotizacion';

    public $timestamps = false;

    protected $fillable = ['cliente_id', 'vendedor_id', 'fecha', 'vence', 'estado'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoCotizacion::class,
            'fecha' => 'datetime',
            'vence' => 'date',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'vendedor_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleCotizacion::class, 'cotizacion_id');
    }

    public function venta(): HasOne
    {
        return $this->hasOne(Venta::class, 'cotizacion_id');
    }

    public function total(): float
    {
        return (float) $this->detalles->sum(fn (DetalleCotizacion $d) => $d->cantidad * $d->precio_unitario);
    }
}
