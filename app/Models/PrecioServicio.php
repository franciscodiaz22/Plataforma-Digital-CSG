<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** Pivote servicio × tipo_vehiculo con llave compuesta. */
class PrecioServicio extends Pivot
{
    protected $table = 'precio_servicio';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['servicio_id', 'tipo_vehiculo_id', 'precio'];

    protected function casts(): array
    {
        return ['precio' => 'decimal:2'];
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function tipoVehiculo(): BelongsTo
    {
        return $this->belongsTo(TipoVehiculo::class, 'tipo_vehiculo_id');
    }
}
