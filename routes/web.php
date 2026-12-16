<?php

use App\Http\Controllers\AnularVentaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\QrController;
use App\Livewire;
use Illuminate\Support\Facades\Route;

// M1 · P01 Iniciar sesión
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'mostrar'])->name('login');
    Route::post('/login', [LoginController::class, 'entrar'])->middleware('throttle:login');
});
Route::post('/logout', [LoginController::class, 'salir'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'rol'])->group(function () {
    // M9 · P02 Panel del día (todos los roles)
    Route::redirect('/', '/panel');
    Route::get('/panel', Livewire\Panel\PanelDelDia::class)->name('panel');

    // M2 · Inventario por medida
    Route::get('/inventario', Livewire\Inventario\InventarioPorMedida::class)->name('inventario');
    Route::get('/qr/{codigo}', [QrController::class, 'ver'])->name('qr.ver');
    Route::get('/inventario/usadas/{gomaUsada}', Livewire\Inventario\GomaUsadaForm::class)
        ->whereNumber('gomaUsada')->name('inventario.usadas.ver');
    Route::get('/inventario/usadas/{gomaUsada}/etiqueta', [QrController::class, 'etiqueta'])->name('inventario.usadas.etiqueta');

    Route::middleware('rol:GERENCIA,ALMACEN')->group(function () {
        Route::get('/inventario/productos/nuevo', Livewire\Inventario\ProductoForm::class)->name('inventario.productos.nuevo');
        Route::get('/inventario/productos/{producto}/editar', Livewire\Inventario\ProductoForm::class)->name('inventario.productos.editar');
        Route::get('/inventario/usadas/nueva', Livewire\Inventario\GomaUsadaForm::class)->name('inventario.usadas.nueva');
        Route::get('/inventario/movimientos', Livewire\Inventario\HistorialMovimientos::class)->name('inventario.movimientos');
    });

    // M3 · Servicios y precios
    Route::get('/servicios', Livewire\Servicios\ServiciosYPrecios::class)->middleware('rol:GERENCIA')->name('servicios');

    // M4 · Clientes, vehículos y plan de flota
    Route::middleware('rol:GERENCIA,CAJERO,VENDEDOR')->group(function () {
        Route::get('/clientes', Livewire\Clientes\ListaClientes::class)->name('clientes');
        Route::get('/clientes/{cliente}', Livewire\Clientes\FichaCliente::class)->name('clientes.ver');
    });

    // M5 · Cotizaciones
    Route::middleware('rol:GERENCIA,VENDEDOR')->group(function () {
        Route::get('/cotizaciones', Livewire\Cotizaciones\ListaCotizaciones::class)->name('cotizaciones');
        Route::get('/cotizaciones/nueva', Livewire\Ventas\Mostrador::class)->name('cotizaciones.nueva');
    });
    Route::get('/cotizaciones/{cotizacion}', Livewire\Cotizaciones\VerCotizacion::class)
        ->middleware('rol:GERENCIA,VENDEDOR,CAJERO')->name('cotizaciones.ver');

    // M6 · Ventas y cobro · M7 e-CF · M8 crédito
    Route::middleware('rol:GERENCIA,CAJERO')->group(function () {
        Route::get('/ventas', Livewire\Ventas\ListaVentas::class)->name('ventas');
        Route::get('/ventas/nueva', Livewire\Ventas\Mostrador::class)->name('ventas.nueva');
        Route::get('/ventas/{venta}/cobro', Livewire\Ventas\Cobro::class)->name('ventas.cobro');
        Route::get('/ecf', Livewire\Ecf\MonitorEcf::class)->name('ecf');
        Route::get('/cuentas-por-cobrar', Livewire\Credito\CuentasPorCobrar::class)->name('cxc');
    });
    Route::post('/ventas/{venta}/anular', AnularVentaController::class)->middleware('rol:GERENCIA')->name('ventas.anular');

    // M1 · Usuarios
    Route::get('/usuarios', Livewire\Usuarios\GestionUsuarios::class)->middleware('rol:GERENCIA')->name('usuarios');
});
