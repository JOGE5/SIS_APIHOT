<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HabitacionController;
use App\Http\Controllers\Api\HuespedController;
use App\Http\Controllers\Api\ReservacionController;
use App\Http\Controllers\Api\PlatoController;


Route::get('/estado', function () {
    return response()->json([
        'success' => true,
        'message' => 'API del Hotel La Mansión funcionando correctamente'
    ]);
});

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('habitaciones', HabitacionController::class);
    Route::apiResource('huespedes', HuespedController::class);
    Route::apiResource('reservaciones', ReservacionController::class);
    Route::apiResource('platos', PlatoController::class);
});