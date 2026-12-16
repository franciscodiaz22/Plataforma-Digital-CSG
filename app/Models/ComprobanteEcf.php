<?php

namespace App\Models;

use App\Enums\EstadoEcf;
use App\Enums\TipoEcf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComprobanteEcf extends Model
{
    protected $table = 'comprobante_ecf';

    public $timestamps = false;

    protected $fillable = ['venta_id', 'tipo_ecf', 'encf', 'estado', 'intentos', 'track_id', 'fecha_envio'];

    protected function casts(): array
    {
        return [
            'tipo_ecf' => TipoEcf::class,
            'estado' => EstadoEcf::class,
            'intentos' => 'integer',
            'fecha_envio' => 'datetime',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }
}
