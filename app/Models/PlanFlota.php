<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanFlota extends Model
{
    use HasFactory;

    protected $table = 'plan_flota';

    public $timestamps = false;

    protected $fillable = ['cliente_id', 'descuento_pct', 'limite_credito', 'dias_credito', 'fecha_inicio', 'activo'];

    protected function casts(): array
    {
        return [
            'descuento_pct' => 'decimal:2',
            'limite_credito' => 'decimal:2',
            'dias_credito' => 'integer',
            'fecha_inicio' => 'date',
            'activo' => 'boolean',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }
}
