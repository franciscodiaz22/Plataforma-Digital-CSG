<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Servicio extends Model
{
    use HasFactory;

    protected $table = 'servicio';

    public $timestamps = false;

    protected $fillable = ['nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function tiposVehiculo(): BelongsToMany
    {
        return $this->belongsToMany(TipoVehiculo::class, 'precio_servicio', 'servicio_id', 'tipo_vehiculo_id')
            ->using(PrecioServicio::class)
            ->withPivot('precio');
    }
}
