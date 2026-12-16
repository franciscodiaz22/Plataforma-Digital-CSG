<?php

use App\Enums\EstadoEcf;
use App\Enums\Rol;
use App\Exceptions\ReglaNegocioException;
use App\Jobs\EnviarEcfJob;
use App\Models\ComprobanteEcf;
use App\Models\Venta;
use App\Services\Ecf\EcfService;
use App\Services\Ecf\ProveedorEcf;
use App\Services\VentaService;
use Illuminate\Support\Facades\Queue;

function ventaPagada(): Venta
{
    $ventas = app(VentaService::class);
    $venta = $ventas->crear(['lineas' => [linea('producto', 4, 2, 50)]], usuario(Rol::CAJERO));
    $ventas->registrarPago($venta, 'EFECTIVO', 100);

    return $venta;
}

it('emite el e-CF por la cola y queda ACEPTADO (HU-08)', function () {
    $c = app(EcfService::class)->emitir(ventaPagada(), 'E32');

    $c->refresh();
    expect($c->encf)->toBe('E320000000003') // los datos de prueba llegan a E320000000002
        ->and($c->estado)->toBe(EstadoEcf::ACEPTADO)
        ->and($c->intentos)->toBe(1)
        ->and($c->track_id)->not->toBeNull();
});

it('emite un solo e-CF por venta', function () {
    $venta = ventaPagada();
    $a = app(EcfService::class)->emitir($venta, 'E32');
    $b = app(EcfService::class)->emitir($venta, 'E32');
    expect($a->id)->toBe($b->id)->and(ComprobanteEcf::where('venta_id', $venta->id)->count())->toBe(1);
});

it('exige RNC o cédula para el E31', function () {
    expect(fn () => app(EcfService::class)->emitir(ventaPagada(), 'E31'))->toThrow(ReglaNegocioException::class);
});

it('si el proveedor no responde, el e-CF queda PENDIENTE y suma el intento (contingencia)', function () {
    Queue::fake();
    $c = app(EcfService::class)->emitir(ventaPagada(), 'E32');
    Queue::assertPushed(EnviarEcfJob::class);

    config(['csg.ecf.simular_fallo' => true]);
    expect(fn () => (new EnviarEcfJob($c->id))->handle(app(ProveedorEcf::class)))->toThrow(RuntimeException::class);

    expect($c->fresh()->estado)->toBe(EstadoEcf::PENDIENTE)->and($c->fresh()->intentos)->toBe(1);
});

it('la tarea programada vuelve a encolar los pendientes', function () {
    Queue::fake();
    $this->artisan('csg:reencolar-ecf')->assertSuccessful();
    Queue::assertPushed(EnviarEcfJob::class, 1); // el E31 pendiente de la venta 3
});
