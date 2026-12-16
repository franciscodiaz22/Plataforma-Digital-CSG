<?php

/*
| Configuración propia de CSG Gestión.
*/
return [

    'negocio' => [
        'nombre' => 'Chino Super Gomas',
        'moneda' => 'RD$',
    ],

    'qr' => [
        'prefijo' => 'CSG-',   // códigos de 10 caracteres: CSG-000101
        'digitos' => 6,
    ],

    'cotizacion' => [
        'dias_vigencia' => 7,  // vence = fecha + 7 días (datos de prueba)
    ],

    'ecf' => [
        // Proveedor de e-CF (punto abierto 5). Por ahora solo existe el de pruebas.
        'proveedor' => env('ECF_PROVEEDOR', 'pruebas'),
        // Para probar la contingencia: el proveedor de pruebas falla siempre.
        'simular_fallo' => (bool) env('ECF_SIMULAR_FALLO', false),
        // Minutos sin respuesta para mostrar el aviso de contingencia en el monitor.
        'minutos_contingencia' => 15,
    ],

    'api' => [
        'peticiones_por_minuto' => 60,
        'habilidad_portal' => 'disponibilidad:leer',
    ],
];
