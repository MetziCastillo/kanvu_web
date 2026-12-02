<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileAppointmentController;
use App\Http\Middleware\EnsureActiveStudent;
use App\Http\Controllers\Api\MobilePasswordController;
use App\Http\Controllers\Api\SchoolGroupController;
use App\Http\Controllers\Api\SchoolYearController; // <-- IMPORTADO CORRECTAMENTE
use App\Http\Controllers\Api\CareerController;    // <-- IMPORTADO CORRECTAMENTE
use App\Models\SchoolYear;

Route::prefix('v1')->group(function () {

    // RUTAS PÚBLICAS

    // Comprobar funcionamiento de la API
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'application' => 'Kanvu',
            'message' => 'La API funciona correctamente',
        ]);
    });

    // Inicio de sesión
    Route::post('/login', [
        MobileAuthController::class,
        'login'
    ])->middleware('throttle:5,1');

    Route::post('/forgot-password', [
        MobilePasswordController::class,
        'forgotPassword'
    ])->middleware('throttle:5,1');

    // RUTAS QUE REQUIEREN AUTENTICACIÓN

    Route::middleware('auth:sanctum')->group(function () {

        // Rutas de Catálogos (CORREGIDAS)
        Route::post('/school-years', [SchoolYearController::class, 'store']);
        Route::post('/school-groups', [SchoolGroupController::class, 'store']);
        Route::post('/careers', [CareerController::class, 'store']);
        Route::put('/careers/{career}', [CareerController::class, 'update']);

        // Cerrar sesión
        Route::post('/logout', [
            MobileAuthController::class,
            'logout'
        ]);

        // RUTAS EXCLUSIVAS PARA ESTUDIANTES ACTIVOS

        Route::middleware(EnsureActiveStudent::class)
            ->group(function () {

                // Consultar datos del estudiante
                Route::get('/me', [
                    MobileAuthController::class,
                    'me'
                ]);

                // Consultar citas
                Route::get('/appointments', [
                    MobileAppointmentController::class,
                    'index'
                ]);

                // Consultar horarios disponibles
                Route::get('/appointments/availability', [
                    MobileAppointmentController::class,
                    'availability'
                ]);

                // Solicitar cita
                Route::post('/appointments', [
                    MobileAppointmentController::class,
                    'store'
                ]);

                // Cancelar cita
                Route::patch('/appointments/{id}/cancel', [
                    MobileAppointmentController::class,
                    'cancel'
                ])->whereNumber('id');
            });
    });
});
