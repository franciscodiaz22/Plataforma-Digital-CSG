<?php

namespace App\Models;

use App\Enums\EstadoGomaUsada;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GomaUsada extends Model
{
    use HasFactory;

    protected $table = 'goma_usada';

    public $timestamps = false;

    protected $fillable = ['codigo_qr', 'medida_id', 'marca', 'vida_restante_pct', 'precio', 'ubicacion', 'estado', 'fecha_ingreso'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoGomaUsada::class,
            'vida_restante_pct' => 'integer',
            'precio' => 'decimal:2',
            'fecha_ingreso' => 'date',
        ];
    }

    public function medida(): BelongsTo
    {
        return $this->belongsTo(Medida::class, 'medida_id');
    }

    public function detalleVenta(): HasOne
    {
        return $this->hasOne(DetalleVenta::class, 'goma_usada_id');
    }

    public function detallesCotizacion(): HasMany
    {
        return $this->hasMany(DetalleCotizacion::class, 'goma_usada_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'goma_usada_id');
    }

    public function descripcion(): string
    {
        return trim("Goma usada {$this->medida?->etiqueta()} {$this->marca} ({$this->vida_restante_pct} %) · {$this->codigo_qr}");
    }
}
