<?php

namespace App\Models;

use App\Enums\CondicionVenta;
use App\Enums\EstadoVenta;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Venta extends Model
{
    use HasFactory;

    protected $table = 'venta';

    public $timestamps = false;

    protected $fillable = ['cliente_id', 'vehiculo_id', 'cotizacion_id', 'cajero_id', 'tecnico_id', 'fecha', 'condicion', 'estado'];

    protected function casts(): array
    {
        return [
            'condicion' => CondicionVenta::class,
            'estado' => EstadoVenta::class,
            'fecha' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function cotizacion(): BelongsTo
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_id');
    }

    public function cajero(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'cajero_id');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'tecnico_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'venta_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'venta_id');
    }

    public function comprobanteEcf(): HasOne
    {
        return $this->hasOne(ComprobanteEcf::class, 'venta_id');
    }

    public function cuentaPorCobrar(): HasOne
    {
        return $this->hasOne(CuentaPorCobrar::class, 'venta_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'venta_id');
    }

    /** Total de la venta según la vista v_venta_total (cantidad × precio − descuento). */
    public function total(): float
    {
        return (float) (DB::table('v_venta_total')->where('venta_id', $this->id)->value('total') ?? 0);
    }

    /** Suma de los pagos registrados. */
    public function pagado(): float
    {
        return (float) $this->pagos()->sum('monto');
    }

    public function saldo(): float
    {
        return max(0, round($this->total() - $this->pagado(), 2));
    }

    /** Agrega la columna `total` desde la vista para listados (evita N+1). */
    public function scopeConTotal($q)
    {
        return $q->addSelect(['total' => DB::table('v_venta_total')->select('total')->whereColumn('v_venta_total.venta_id', 'venta.id')])
            ->addSelect(['pagado' => Pago::query()->selectRaw('COALESCE(SUM(monto), 0)')->whereColumn('pago.venta_id', 'venta.id')]);
    }
}
