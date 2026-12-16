<?php

use App\Enums\EstadoGomaUsada;
use App\Enums\Rol;
use App\Exceptions\ReglaNegocioException;
use App\Models\GomaUsada;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\InventarioService;

beforeEach(fn () => $this->inv = app(InventarioService::class));

it('registra entradas con su movimiento positivo', function () {
    $this->inv->entrada(Producto::find(2), 6, usuario(Rol::ALMACEN), 'Compra');
    expect(Producto::find(2)->existencia)->toBe(10)
        ->and(MovimientoInventario::latest('id')->first()->cantidad)->toBe(6);
});

it('ajusta a la existencia contada', function () {
    $this->inv->ajustarA(Producto::find(4), 95, usuario(Rol::ALMACEN), 'Conteo');
    expect(Producto::find(4)->existencia)->toBe(95)
        ->and(MovimientoInventario::latest('id')->first()->cantidad)->toBe(-5);
});

it('nunca deja la existencia negativa ni crea movimientos de 0', function () {
    expect(fn () => $this->inv->salida(Producto::find(2), 5, usuario(Rol::CAJERO)))->toThrow(ReglaNegocioException::class);
    expect(fn () => $this->inv->ajustarA(Producto::find(2), 4, usuario(Rol::ALMACEN), 'x'))->toThrow(ReglaNegocioException::class);
    expect(Producto::find(2)->existencia)->toBe(4);
});

it('registra una goma usada con el siguiente código QR (HU-02)', function () {
    $goma = $this->inv->registrarGomaUsada(['medida_id' => 1, 'vida_restante_pct' => 80, 'precio' => 2400], usuario(Rol::ALMACEN));
    expect($goma->codigo_qr)->toBe('CSG-000105')
        ->and($goma->estado)->toBe(EstadoGomaUsada::DISPONIBLE)
        ->and($goma->movimientos()->sole()->cantidad)->toBe(1);
});

it('descarta y reintegra una goma usada con su ajuste', function () {
    $goma = GomaUsada::find(1);
    $this->inv->cambiarEstadoUsada($goma, EstadoGomaUsada::DESCARTADA, usuario(Rol::ALMACEN));
    expect($goma->fresh()->estado)->toBe(EstadoGomaUsada::DESCARTADA);
    $this->inv->cambiarEstadoUsada($goma, EstadoGomaUsada::DISPONIBLE, usuario(Rol::ALMACEN));
    expect($goma->movimientos()->pluck('cantidad')->all())->toBe([-1, 1]);

    expect(fn () => $this->inv->cambiarEstadoUsada(GomaUsada::find(2), EstadoGomaUsada::DISPONIBLE, usuario(Rol::ALMACEN)))
        ->toThrow(ReglaNegocioException::class); // vendida
});

it('marca los productos bajo el mínimo (HU-12)', function () {
    expect(Producto::bajoMinimo()->count())->toBe(0);
    app(InventarioService::class)->salida(Producto::find(1), 4, usuario(Rol::CAJERO));
    expect(Producto::bajoMinimo()->pluck('id')->all())->toBe([1]); // 4 ≤ 4
});
