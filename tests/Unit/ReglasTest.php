<?php

use App\Models\Cliente;
use App\Models\Medida;
use App\Services\CreditoService;
use App\Services\PrecioService;
use App\Services\QrService;

it('arma la etiqueta de la medida', function () {
    expect(Medida::find(1)->etiqueta())->toBe('205/55R16')
        ->and((new Medida(['ancho' => 90, 'perfil' => null, 'rin' => 17]))->etiqueta())->toBe('90R17');
});

it('da el precio del servicio según el tipo de vehículo (HU-11)', function () {
    $p = app(PrecioService::class);
    expect($p->precioServicio(1, 1))->toBe(100.0)   // Parcho · Motor
        ->and($p->precioServicio(1, 4))->toBe(500.0)  // Parcho · Camión
        ->and($p->precioServicio(4, 4))->toBeNull();  // Alineación · Camión no existe
});

it('aplica el descuento de flota a gomas y repuestos, no a servicios', function () {
    $p = app(PrecioService::class);
    expect($p->descuentoLinea('producto', 10, 50, 8))->toBe(40.0)
        ->and($p->descuentoLinea('usada', 1, 2000, 10))->toBe(200.0)
        ->and($p->descuentoLinea('servicio', 2, 600, 10))->toBe(0.0);
});

it('calcula saldo, crédito disponible y vencimiento', function () {
    $rivas = Cliente::find(2);
    expect($rivas->saldoPendiente())->toBe(12220.0)
        ->and(app(CreditoService::class)->disponible($rivas))->toBe(150000.0 - 12220.0)
        ->and(app(CreditoService::class)->fechaVencimiento($rivas->ventas()->find(3))->toDateString())->toBe('2027-01-13');
});

it('lee el código de la etiqueta QR', function () {
    $qr = app(QrService::class);
    expect($qr->extraerCodigo('https://gestion.csg.do/qr/CSG-000101'))->toBe('CSG-000101')
        ->and($qr->extraerCodigo('101'))->toBe('CSG-000101')
        ->and($qr->extraerCodigo('hola'))->toBeNull()
        ->and($qr->siguienteCodigo())->toBe('CSG-000105')
        ->and($qr->svg('CSG-000101'))->toContain('<svg');
});
