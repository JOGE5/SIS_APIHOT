<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HabitacionController;
use App\Http\Controllers\Api\HuespedController;
use App\Http\Controllers\Api\PlatoController;
use App\Http\Controllers\Api\ReservacionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UsuarioController;
Route::get('/estado', function () {
    return response()->json([
        'success' => true,
        'message' => 'API del Hotel La Mansión funcionando correctamente',
    ]);
});

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    /*
    |--------------------------------------------------------------------------
    | Habitaciones
    |--------------------------------------------------------------------------
    | SUPER ADMIN y ADMIN administran.
    | RECEPCIONISTA solo consulta.
    */
    Route::get('/habitaciones', [HabitacionController::class, 'index'])
        ->middleware('role:SUPER ADMIN|ADMIN|RECEPCIONISTA');

    Route::get('/habitaciones/{habitacion}', [HabitacionController::class, 'show'])
        ->middleware('role:SUPER ADMIN|ADMIN|RECEPCIONISTA');

    Route::post('/habitaciones', [HabitacionController::class, 'store'])
        ->middleware('role:SUPER ADMIN|ADMIN');

    Route::put('/habitaciones/{habitacion}', [HabitacionController::class, 'update'])
        ->middleware('role:SUPER ADMIN|ADMIN');

    Route::patch('/habitaciones/{habitacion}', [HabitacionController::class, 'update'])
        ->middleware('role:SUPER ADMIN|ADMIN');

    Route::delete('/habitaciones/{habitacion}', [HabitacionController::class, 'destroy'])
        ->middleware('role:SUPER ADMIN|ADMIN');

    /*
    |--------------------------------------------------------------------------
    | Huéspedes
    |--------------------------------------------------------------------------
    | SUPER ADMIN, ADMIN y RECEPCIONISTA gestionan huéspedes.
    */
    Route::apiResource('huespedes', HuespedController::class)
        ->middleware('role:SUPER ADMIN|ADMIN|RECEPCIONISTA')
        ->parameters(['huespedes' => 'huesped']);

    /*
    |--------------------------------------------------------------------------
    | Reservaciones
    |--------------------------------------------------------------------------
    | SUPER ADMIN, ADMIN y RECEPCIONISTA gestionan reservaciones.
    */
    Route::apiResource('reservaciones', ReservacionController::class)
        ->middleware('role:SUPER ADMIN|ADMIN|RECEPCIONISTA')
        ->parameters(['reservaciones' => 'reservacion']);

    /*
    |--------------------------------------------------------------------------
    | Reservaciones para Huésped
    |--------------------------------------------------------------------------
    | HUESPED puede consultar sus reservaciones, crear solicitudes y cancelar.
    */
    Route::get('/huesped/reservaciones', [ReservacionController::class, 'huespedIndex'])
        ->middleware('role:HUESPED');

    Route::post('/huesped/reservaciones', [ReservacionController::class, 'huespedStore'])
        ->middleware('role:HUESPED');

    Route::patch('/huesped/reservaciones/{reservacion}/cancelar', [ReservacionController::class, 'huespedCancelar'])
        ->middleware('role:HUESPED');

    /*
    |--------------------------------------------------------------------------
    | Platos
    |--------------------------------------------------------------------------
    | SUPER ADMIN y ADMIN administran.
    | RECEPCIONISTA y HUESPED pueden consultar.
    */
    Route::get('/platos', [PlatoController::class, 'index'])
        ->middleware('role:SUPER ADMIN|ADMIN|RECEPCIONISTA|HUESPED');

    Route::get('/platos/{plato}', [PlatoController::class, 'show'])
        ->middleware('role:SUPER ADMIN|ADMIN|RECEPCIONISTA|HUESPED');

    Route::post('/platos', [PlatoController::class, 'store'])
        ->middleware('role:SUPER ADMIN|ADMIN');

    Route::put('/platos/{plato}', [PlatoController::class, 'update'])
        ->middleware('role:SUPER ADMIN|ADMIN');

    Route::patch('/platos/{plato}', [PlatoController::class, 'update'])
        ->middleware('role:SUPER ADMIN|ADMIN');

    Route::delete('/platos/{plato}', [PlatoController::class, 'destroy'])
        ->middleware('role:SUPER ADMIN|ADMIN');
    /*
|--------------------------------------------------------------------------
| Usuarios administrativos
|--------------------------------------------------------------------------
| SUPER ADMIN y ADMIN pueden gestionar usuarios.
*/
    Route::apiResource('usuarios', UsuarioController::class)
    ->middleware('role:SUPER ADMIN|ADMIN')
        ->parameters(['usuarios' => 'usuario']);
});