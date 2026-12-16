<?php

use Illuminate\Support\Facades\Route;

// Las pantallas llegan con cada módulo, desde el M1 (acceso por rol).
Route::get('/', fn () => 'CSG Gestión · proyecto base');
