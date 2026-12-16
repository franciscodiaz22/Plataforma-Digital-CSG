<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehiculo extends Model
{
    use HasFactory;

    protected $table = 'vehiculo';

    public $timestamps = false;

    protected $fillable = ['cliente_id', 'tipo_vehiculo_id', 'placa', 'marca', 'modelo'];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function tipoVehiculo(): BelongsTo
    {
        return $this->belongsTo(TipoVehiculo::class, 'tipo_vehiculo_id');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class, 'vehiculo_id');
    }

    public function etiqueta(): string
    {
        return trim("{$this->placa} · {$this->marca} {$this->modelo}");
    }
}
