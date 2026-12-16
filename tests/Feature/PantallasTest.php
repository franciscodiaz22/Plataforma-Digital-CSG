<?php

use App\Enums\EstadoVenta;
use App\Enums\Rol;
use App\Livewire\Clientes\FichaCliente;
use App\Livewire\Inventario\GomaUsadaForm;
use App\Livewire\Inventario\InventarioPorMedida;
use App\Livewire\Inventario\ProductoForm;
use App\Livewire\Servicios\ServiciosYPrecios;
use App\Livewire\Ventas\Cobro;
use App\Livewire\Ventas\Mostrador;
use App\Models\Cliente;
use App\Models\GomaUsada;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('P03 filtra por medida mientras se escribe', function () {
    $this->actingAs(usuario(Rol::TECNICO));
    Livewire::test(InventarioPorMedida::class)
        ->set('ancho', '265')
        ->assertSee('Goma 265/70R16')->assertSee('CSG-000104')
        ->assertDontSee('Goma 205/55R16')->assertDontSee('Fila A-2');
});

it('P05 crea un producto con existencia inicial y registra una entrada', function () {
    $this->actingAs(usuario(Rol::ALMACEN));
    Livewire::test(ProductoForm::class)
        ->set('tipo', 'GOMA_NUEVA')->set('ancho', 195)->set('perfil', 65)->set('rin', 15)
        ->set('marca', 'Hankook')->set('costo', 3000)->set('precio', 4200)->set('existencia_minima', 2)->set('existencia_inicial', 6)
        ->call('guardar')->assertHasNoErrors()->assertRedirect();

    $p = Producto::where('marca', 'Hankook')->sole();
    expect($p->descripcion)->toBe('Goma 195/65R15')->and($p->existencia)->toBe(6);

    Livewire::test(ProductoForm::class, ['producto' => $p])->set('entrada_cantidad', 4)->call('registrarEntrada');
    expect($p->fresh()->existencia)->toBe(10);
});

it('P04 registra una goma usada y genera su QR', function () {
    $this->actingAs(usuario(Rol::ALMACEN));
    Livewire::test(GomaUsadaForm::class)
        ->set('ancho', 205)->set('perfil', 55)->set('rin', 16)->set('marca', 'Pirelli')
        ->set('vida_restante_pct', 65)->set('precio', 2100)->set('ubicacion', 'Fila D-1')
        ->call('guardar')->assertHasNoErrors()->assertRedirect();

    expect(GomaUsada::where('marca', 'Pirelli')->sole()->codigo_qr)->toBe('CSG-000105');
});

it('P04 valida la vida restante entre 10 y 100', function () {
    $this->actingAs(usuario(Rol::ALMACEN));
    Livewire::test(GomaUsadaForm::class)
        ->set('ancho', 205)->set('rin', 16)->set('vida_restante_pct', 5)->set('precio', 100)
        ->call('guardar')->assertHasErrors('vida_restante_pct');
});

it('P06 y P07: vende en el mostrador, cobra en efectivo con devuelta y emite el e-CF', function () {
    $this->actingAs(usuario(Rol::CAJERO));

    Livewire::test(Mostrador::class)
        ->call('seleccionarCliente', 1)            // Carlos, un solo vehículo (Carro)
        ->assertSet('vehiculo_id', 1)
        ->call('agregarProducto', 1)
        ->call('agregarProducto', 1)
        ->call('agregarServicio', 2)               // Montaje · Carro = 150
        ->assertSee('11,150.00')
        ->set('tecnico_id', usuario(Rol::TECNICO)->id)
        ->call('cobrar')
        ->assertRedirect();

    $venta = Venta::latest('id')->first();
    expect($venta->total())->toBe(11150.0)->and($venta->tecnico_id)->toBe(usuario(Rol::TECNICO)->id);

    Livewire::test(Cobro::class, ['venta' => $venta])
        ->set('metodo', 'EFECTIVO')->set('monto', 12000)
        ->call('registrarPago')
        ->assertSet('devuelta', 850.0);

    $venta->refresh();
    expect($venta->estado)->toBe(EstadoVenta::PAGADA)
        ->and($venta->comprobanteEcf->tipo_ecf->value)->toBe('E32');
});

it('P06 convierte una cotización en venta', function () {
    $this->actingAs(usuario(Rol::CAJERO));
    Livewire::test(Mostrador::class)
        ->call('cargarCotizacion', 3)               // goma usada CSG-000103 reservada
        ->assertSet('cotizacion_id', 3)
        ->call('cobrar')->assertRedirect();

    expect(GomaUsada::find(3)->estado->value)->toBe('VENDIDA');
});

it('P06 no ofrece crédito sin plan y avisa del límite', function () {
    $this->actingAs(usuario(Rol::CAJERO));
    Livewire::test(Mostrador::class)
        ->call('seleccionarCliente', 1)
        ->call('agregarProducto', 4)
        ->set('condicion', 'CREDITO')
        ->call('cobrar')
        ->assertDispatched('aviso');
    expect(Venta::count())->toBe(5);
});

it('P07 envía a crédito lo que falta', function () {
    $this->actingAs(usuario(Rol::CAJERO));
    Livewire::test(Mostrador::class)
        ->call('seleccionarCliente', 3)->call('agregarProducto', 4)->set('condicion', 'CREDITO')->call('cobrar');
    $venta = Venta::latest('id')->first();

    expect($venta->condicion->value)->toBe('CREDITO');
    Livewire::test(Cobro::class, ['venta' => $venta])->call('enviarACredito')->assertNotDispatched('aviso', tipo: 'error');
    $venta = $venta->fresh();
    expect($venta->cuentaPorCobrar)->not->toBeNull()
        ->and($venta->cuentaPorCobrar->vence->toDateString())->toBe(today()->addDays(15)->toDateString())
        ->and($venta->comprobanteEcf->tipo_ecf->value)->toBe('E31'); // Distribuidora Norte tiene RNC
});

it('P08 solo gerencia inscribe el plan de flota', function () {
    $this->actingAs(usuario(Rol::CAJERO));
    Livewire::test(FichaCliente::class, ['cliente' => Cliente::find(1)])->call('guardarPlan')->assertForbidden();

    $this->actingAs(usuario(Rol::GERENCIA));
    Livewire::test(FichaCliente::class, ['cliente' => Cliente::find(1)])
        ->set('descuento_pct', 35)->call('guardarPlan')->assertHasErrors('descuento_pct')
        ->set('descuento_pct', 5)->set('limite_credito', 20000)->set('dias_credito', 15)->call('guardarPlan')->assertHasNoErrors();
    expect((float) Cliente::find(1)->planFlota->descuento_pct)->toBe(5.0);
});

it('P09 guarda la matriz de precios', function () {
    $this->actingAs(usuario(Rol::GERENCIA));
    Livewire::test(ServiciosYPrecios::class)
        ->set('precios.4.3', '1500')   // Alineación · Jeepeta
        ->set('precios.1.1', '')       // quitar Parcho · Motor
        ->call('guardar');

    expect((float) DB::table('precio_servicio')->where(['servicio_id' => 4, 'tipo_vehiculo_id' => 3])->value('precio'))->toBe(1500.0)
        ->and(DB::table('precio_servicio')->where(['servicio_id' => 1, 'tipo_vehiculo_id' => 1])->exists())->toBeFalse();
});
