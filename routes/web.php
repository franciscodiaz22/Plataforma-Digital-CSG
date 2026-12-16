<?php

use App\Http\Controllers\Auth\LoginController;
use App\Livewire;
use Illuminate\Support\Facades\Route;

// M1 · P01 Iniciar sesión
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'mostrar'])->name('login');
    Route::post('/login', [LoginController::class, 'entrar'])->middleware('throttle:login');
});
Route::post('/logout', [LoginController::class, 'salir'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'rol'])->group(function () {
    // Panel provisional: el panel por rol llega con el M9
    Route::redirect('/', '/panel');
    Route::view('/panel', 'panel-provisional')->name('panel');

    // M1 · Usuarios
    Route::get('/usuarios', Livewire\Usuarios\GestionUsuarios::class)->middleware('rol:GERENCIA')->name('usuarios');
});
