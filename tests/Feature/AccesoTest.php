<?php

use App\Enums\Rol;
use App\Models\Usuario;

it('inicia sesión con un usuario de prueba y llega al panel', function () {
    $this->post('/login', ['email' => 'caja@csg.test', 'password' => 'password'])
        ->assertRedirect(route('panel'));
    $this->assertAuthenticatedAs(usuario(Rol::CAJERO));
});

it('rechaza una contraseña incorrecta', function () {
    $this->post('/login', ['email' => 'caja@csg.test', 'password' => 'otra'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('no deja entrar a un usuario desactivado', function () {
    usuario(Rol::CAJERO)->update(['activo' => false]);
    $this->post('/login', ['email' => 'caja@csg.test', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('manda al login a quien no ha iniciado sesión', function () {
    $this->get('/inventario')->assertRedirect('/login');
});

it('cierra la sesión', function () {
    $this->actingAs(usuario(Rol::CAJERO))->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

it('responde 403 a un rol sin permiso', function (Rol $rol, string $ruta) {
    $this->actingAs(usuario($rol))->get($ruta)->assertForbidden();
})->with([
    'técnico en ventas' => [Rol::TECNICO, '/ventas'],
    'técnico en nueva venta' => [Rol::TECNICO, '/ventas/nueva'],
    'vendedor en usuarios' => [Rol::VENDEDOR, '/usuarios'],
    'vendedor en cobro' => [Rol::VENDEDOR, '/ventas/1/cobro'],
    'almacén en clientes' => [Rol::ALMACEN, '/clientes'],
    'cajero en servicios' => [Rol::CAJERO, '/servicios'],
    'cajero en nuevo producto' => [Rol::CAJERO, '/inventario/productos/nuevo'],
    'cajero en cotizaciones' => [Rol::CAJERO, '/cotizaciones'],
    'almacén en e-CF' => [Rol::ALMACEN, '/ecf'],
]);

it('no deja anular una venta a quien no es gerencia', function () {
    $this->actingAs(usuario(Rol::CAJERO))->post('/ventas/1/anular')->assertForbidden();
});

it('abre cada pantalla permitida para su rol', function (Rol $rol, array $rutas) {
    $this->actingAs(usuario($rol));
    foreach ($rutas as $ruta) {
        $this->get($ruta)->assertOk();
    }
})->with([
    'gerencia' => [Rol::GERENCIA, [
        '/panel', '/inventario', '/inventario/productos/nuevo', '/inventario/productos/1/editar', '/inventario/usadas/nueva',
        '/inventario/usadas/1', '/inventario/usadas/1/etiqueta', '/inventario/movimientos', '/servicios', '/clientes', '/clientes/2',
        '/cotizaciones', '/cotizaciones/nueva', '/cotizaciones/2', '/ventas', '/ventas/nueva', '/ventas/nueva?cotizacion=2',
        '/ventas/3/cobro', '/ecf', '/cuentas-por-cobrar', '/usuarios',
    ]],
    'cajero' => [Rol::CAJERO, ['/panel', '/inventario', '/inventario/usadas/1', '/clientes', '/clientes/1', '/ventas', '/ventas/nueva?usada=1', '/ventas/1/cobro', '/cotizaciones/3', '/ecf', '/cuentas-por-cobrar']],
    'almacén' => [Rol::ALMACEN, ['/panel', '/inventario', '/inventario/productos/4/editar', '/inventario/usadas/nueva', '/inventario/usadas/2', '/inventario/movimientos']],
    'técnico' => [Rol::TECNICO, ['/panel', '/inventario', '/inventario/usadas/3']],
    'vendedor' => [Rol::VENDEDOR, ['/panel', '/inventario', '/clientes', '/clientes/3', '/cotizaciones', '/cotizaciones/nueva', '/cotizaciones/nueva?usada=4', '/cotizaciones/1']],
]);

it('abre la ficha de la goma al escanear su QR', function () {
    $this->actingAs(usuario(Rol::TECNICO))->get('/qr/CSG-000101')->assertRedirect(route('inventario.usadas.ver', 1));
    $this->actingAs(usuario(Rol::TECNICO))->get('/qr/CSG-999999')->assertNotFound();
});
