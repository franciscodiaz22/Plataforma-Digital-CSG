<?php

use App\Enums\EstadoCotizacion;
use App\Enums\EstadoCuentaPorCobrar;
use App\Enums\EstadoGomaUsada;
use App\Enums\EstadoVenta;
use App\Enums\Rol;
use App\Exceptions\ReglaNegocioException;
use App\Models\Cotizacion;
use App\Models\GomaUsada;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\CotizacionService;
use App\Services\VentaService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->ventas = app(VentaService::class);
    $this->cajero = usuario(Rol::CAJERO);
});

it('no vende dos veces la misma goma usada (HU-07)', function () {
    $this->ventas->crear(['lineas' => [linea('usada', 1, 1, 2200)]], $this->cajero);
    expect(GomaUsada::find(1)->estado)->toBe(EstadoGomaUsada::VENDIDA);

    expect(fn () => $this->ventas->crear(['lineas' => [linea('usada', 1, 1, 2200)]], $this->cajero))
        ->toThrow(ReglaNegocioException::class);
});

it('la base de datos también impide repetir una goma usada en detalle_venta', function () {
    // CSG-000102 ya está vendida en la venta 2
    expect(fn () => DB::table('detalle_venta')->insert([
        'venta_id' => 1, 'goma_usada_id' => 2, 'cantidad' => 1, 'precio_unitario' => 1800, 'descuento' => 0,
    ]))->toThrow(QueryException::class);
});

it('descuenta la existencia y crea el movimiento de salida', function () {
    $venta = $this->ventas->crear(['lineas' => [linea('producto', 1, 3, 5500)]], $this->cajero);

    expect(Producto::find(1)->existencia)->toBe(5); // 8 − 3
    $mov = MovimientoInventario::where('venta_id', $venta->id)->sole();
    expect($mov->cantidad)->toBe(-3)->and($mov->producto_id)->toBe(1)->and($mov->tipo->value)->toBe('SALIDA');
});

it('no vende más de lo que hay y no deja nada a medias', function () {
    expect(fn () => $this->ventas->crear(['lineas' => [linea('usada', 4, 1, 2500), linea('producto', 2, 50, 8900)]], $this->cajero))
        ->toThrow(ReglaNegocioException::class);

    expect(Venta::count())->toBe(5)
        ->and(GomaUsada::find(4)->estado)->toBe(EstadoGomaUsada::DISPONIBLE)
        ->and(Producto::find(2)->existencia)->toBe(4);
});

it('calcula el total igual que v_venta_total, con descuento de flota solo en gomas y repuestos', function () {
    // Transporte Rivas (10 %): 2 × 8,900 con descuento + 2 montajes de camión sin descuento
    $venta = $this->ventas->crear([
        'cliente_id' => 2, 'vehiculo_id' => 2,
        'lineas' => [linea('producto', 2, 2, 8900), linea('servicio', 2, 2, 600)],
    ], $this->cajero);

    expect($venta->total())->toBe(17220.0) // igual que la venta 3 de prueba
        ->and((float) $venta->detalles()->where('producto_id', 2)->value('descuento'))->toBe(1780.0)
        ->and((float) $venta->detalles()->where('servicio_id', 2)->value('descuento'))->toBe(0.0);
});

it('respeta el límite de crédito del plan de flota (regla 18)', function () {
    DB::table('plan_flota')->where('cliente_id', 3)->update(['descuento_pct' => 0, 'limite_credito' => 1000]);
    // disponible = 1,000 − 460 = 540
    expect(fn () => $this->ventas->crear(['cliente_id' => 3, 'condicion' => 'CREDITO', 'lineas' => [linea('producto', 4, 11, 50)]], $this->cajero))
        ->toThrow(ReglaNegocioException::class, 'límite de crédito');

    $venta = $this->ventas->crear(['cliente_id' => 3, 'condicion' => 'CREDITO', 'lineas' => [linea('producto', 4, 10, 50)]], $this->cajero);
    expect($venta->total())->toBe(500.0);
});

it('no vende a crédito a un cliente sin plan de flota con crédito', function () {
    expect(fn () => $this->ventas->crear(['cliente_id' => 1, 'condicion' => 'CREDITO', 'lineas' => [linea('producto', 4, 1, 50)]], $this->cajero))
        ->toThrow(ReglaNegocioException::class);
    expect(fn () => $this->ventas->crear(['condicion' => 'CREDITO', 'lineas' => [linea('producto', 4, 1, 50)]], $this->cajero))
        ->toThrow(ReglaNegocioException::class);
});

it('pasa a PAGADA cuando los pagos llegan al total y no acepta pagar de más', function () {
    $venta = $this->ventas->crear(['lineas' => [linea('producto', 4, 4, 50)]], $this->cajero);

    $this->ventas->registrarPago($venta, 'EFECTIVO', 100);
    expect($venta->fresh()->estado)->toBe(EstadoVenta::ABIERTA);
    expect(fn () => $this->ventas->registrarPago($venta, 'TARJETA', 150))->toThrow(ReglaNegocioException::class);

    $this->ventas->registrarPago($venta, 'TARJETA', 100);
    expect($venta->fresh()->estado)->toBe(EstadoVenta::PAGADA);
});

it('crea la cuenta por cobrar con su vencimiento y la salda con el último abono (reglas 17 y 19)', function () {
    $venta = $this->ventas->crear(['cliente_id' => 2, 'condicion' => 'CREDITO', 'lineas' => [linea('producto', 1, 2, 5500)]], $this->cajero);
    // 11,000 − 10 % = 9,900; abono inicial 900
    $this->ventas->registrarPago($venta, 'TRANSFERENCIA', 900);
    $cuenta = $this->ventas->cerrarACredito($venta);

    expect((float) $cuenta->monto)->toBe(9000.0)
        ->and($cuenta->vence->toDateString())->toBe(today()->addDays(30)->toDateString())
        ->and($venta->cliente->saldoPendiente())->toBe(12220.0 + 9000.0);

    $this->ventas->registrarPago($venta, 'EFECTIVO', 9000);
    expect($cuenta->fresh()->estado)->toBe(EstadoCuentaPorCobrar::SALDADA)
        ->and($venta->fresh()->estado)->toBe(EstadoVenta::PAGADA);
});

it('reserva las gomas usadas al cotizar y las vende al convertir (reglas 9 y 11)', function () {
    $cotizacion = app(CotizacionService::class)->crear([
        'cliente_id' => 1,
        'lineas' => [linea('usada', 4, 1, 2500), linea('servicio', 2, 1, 150)],
    ], usuario(Rol::VENDEDOR));
    expect(GomaUsada::find(4)->estado)->toBe(EstadoGomaUsada::RESERVADA);

    // otra venta no puede llevarse la goma reservada
    expect(fn () => $this->ventas->crear(['lineas' => [linea('usada', 4, 1, 2500)]], $this->cajero))->toThrow(ReglaNegocioException::class);

    $this->ventas->crear(['cliente_id' => 1, 'cotizacion_id' => $cotizacion->id, 'lineas' => [linea('usada', 4, 1, 2500), linea('servicio', 2, 1, 150)]], $this->cajero);
    expect($cotizacion->fresh()->estado)->toBe(EstadoCotizacion::CONVERTIDA)
        ->and(GomaUsada::find(4)->estado)->toBe(EstadoGomaUsada::VENDIDA);

    // una cotización se convierte una sola vez
    expect(fn () => $this->ventas->crear(['cotizacion_id' => $cotizacion->id, 'lineas' => [linea('producto', 4, 1, 50)]], $this->cajero))
        ->toThrow(ReglaNegocioException::class);
});

it('vence las cotizaciones pasadas y libera sus gomas', function () {
    Cotizacion::whereKey(3)->update(['vence' => today()->subDay()]);

    $this->artisan('csg:vencer-cotizaciones')->assertSuccessful();

    expect(Cotizacion::find(3)->estado)->toBe(EstadoCotizacion::VENCIDA)
        ->and(GomaUsada::find(3)->estado)->toBe(EstadoGomaUsada::DISPONIBLE)
        ->and(Cotizacion::find(2)->estado)->toBe(EstadoCotizacion::ABIERTA);
});

it('al anular devuelve los productos al inventario y salda la cuenta (gerencia)', function () {
    $this->actingAs(usuario(Rol::GERENCIA))->post('/ventas/3/anular')->assertRedirect();

    expect(Venta::find(3)->estado)->toBe(EstadoVenta::ANULADA)
        ->and(Producto::find(2)->existencia)->toBe(6) // 4 + 2 devueltas
        ->and(DB::table('cuenta_por_cobrar')->where('venta_id', 3)->value('estado'))->toBe('SALDADA');
});
