<?php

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

// Tareas programadas (cron: * * * * * php artisan schedule:run)
Schedule::command('csg:vencer-cotizaciones')->dailyAt('00:05');
Schedule::command('csg:reencolar-ecf')->everyFiveMinutes()->withoutOverlapping();
