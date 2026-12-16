<?php

use App\Enums\Rol;
use App\Models\Usuario;
use App\Services\CotizacionService;
use App\Services\Ecf\EcfService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('csg:vencer-cotizaciones', function (CotizacionService $cotizaciones) {
    $n = $cotizaciones->vencerCotizaciones();
    $this->info("Cotizaciones marcadas como VENCIDA: {$n}");
})->purpose('Marca VENCIDA las cotizaciones ABIERTA cuya fecha vence ya pasó y libera sus gomas usadas');

Artisan::command('csg:reencolar-ecf', function (EcfService $ecf) {
    $n = $ecf->reencolarPendientes();
    $this->info("e-CF encolados: {$n}");
})->purpose('Vuelve a encolar los e-CF en PENDIENTE o ENVIADO');

Artisan::command('csg:token-portal {email : Correo de un usuario de gerencia que emite el token}', function (string $email) {
    $usuario = Usuario::where('email', $email)->where('rol', Rol::GERENCIA)->first();
    if (! $usuario) {
        $this->error('No existe un usuario de gerencia con ese correo.');

        return 1;
    }
    $token = $usuario->createToken('CSG Conector', [config('csg.api.habilidad_portal')]);
    $this->info('Token para «CSG Conector» (cópialo ahora; no se vuelve a mostrar):');
    $this->line($token->plainTextToken);

    return 0;
})->purpose('Emite el token de solo lectura de la API para el complemento CSG Conector');

// Tareas programadas (cron: * * * * * php artisan schedule:run)
Schedule::command('csg:vencer-cotizaciones')->dailyAt('00:05');
Schedule::command('csg:reencolar-ecf')->everyFiveMinutes()->withoutOverlapping();
