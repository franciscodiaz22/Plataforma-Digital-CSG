<?php

use App\Enums\Rol;

it('exige token', function () {
    $this->getJson('/api/v1/disponibilidad?ancho=205&perfil=55&rin=16')->assertUnauthorized();
});

it('exige la habilidad de solo lectura del portal', function () {
    $token = usuario(Rol::GERENCIA)->createToken('otro', ['otra:cosa'])->plainTextToken;
    $this->withToken($token)->getJson('/api/v1/disponibilidad')->assertForbidden();
});

it('devuelve existencias y precios de la medida, sin costos ni clientes', function () {
    $token = usuario(Rol::GERENCIA)->createToken('CSG Conector', ['disponibilidad:leer'])->plainTextToken;

    $respuesta = $this->withToken($token)->getJson('/api/v1/disponibilidad?ancho=205&perfil=55&rin=16')->assertOk();

    expect($respuesta->json('data'))->toBe([
        ['medida' => '205/55R16', 'ancho' => 205, 'perfil' => 55, 'rin' => 16, 'condicion' => 'NUEVA', 'marca' => 'Firestone', 'precio' => 5500, 'cantidad' => 8],
        ['medida' => '205/55R16', 'ancho' => 205, 'perfil' => 55, 'rin' => 16, 'condicion' => 'USADA', 'marca' => 'Michelin', 'precio' => 2200, 'cantidad' => 1],
    ]);
    expect(json_encode($respuesta->json()))->not->toContain('costo')->not->toContain('cliente');
});

it('valida los parámetros', function () {
    $token = usuario(Rol::GERENCIA)->createToken('CSG Conector', ['disponibilidad:leer'])->plainTextToken;
    $this->withToken($token)->getJson('/api/v1/disponibilidad?ancho=abc')->assertUnprocessable();
});

it('emite el token con el comando de consola', function () {
    $this->artisan('csg:token-portal', ['email' => 'gerencia@csg.test'])->assertSuccessful();
    $this->artisan('csg:token-portal', ['email' => 'caja@csg.test'])->assertFailed();
});
