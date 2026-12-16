<?php

use App\Services\CotizacionService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('csg:vencer-cotizaciones', function (CotizacionService $cotizaciones) {
    $n = $cotizaciones->vencerCotizaciones();
    $this->info("Cotizaciones marcadas como VENCIDA: {$n}");
})->purpose('Marca VENCIDA las cotizaciones ABIERTA cuya fecha vence ya pasó y libera sus gomas usadas');

// Tareas programadas (cron: * * * * * php artisan schedule:run)
Schedule::command('csg:vencer-cotizaciones')->dailyAt('00:05');
