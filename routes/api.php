<?php

use App\Http\Controllers\Api\DisponibilidadController;
use Illuminate\Support\Facades\Route;

// M10 · API del portal (HU-01). Token de Sanctum emitido para «CSG Conector», solo lectura.
Route::prefix('v1')
    ->middleware(['auth:sanctum', 'abilities:'.config('csg.api.habilidad_portal', 'disponibilidad:leer'), 'throttle:portal'])
    ->group(function () {
        Route::get('/disponibilidad', DisponibilidadController::class)->name('api.disponibilidad');
    });
