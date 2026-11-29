<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\ZonaController;
use Illuminate\Support\Facades\Route;

Route::get('/user', [AuthController::class, 'profile'])->middleware('auth:sanctum');

Route::get('/zonas', [ZonaController::class, 'obtenerZonas']);
Route::get('/zona/{idzona}', [ZonaController::class, 'obtenerZona']);
Route::get('/zonaspais/{idpais}', [ZonaController::class, 'obtenerZonaPais']);
Route::post('/nuevazona', [ZonaController::class, 'crearZona']);

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);
});
