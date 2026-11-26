<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InsumoController;

/*
|--------------------------------------------------------------------------
| Rutas API - Módulo de Control de Insumos y Costos de Mantenimiento
|--------------------------------------------------------------------------
*/

// Ruta pública: única que no requiere token Bearer
Route::post('/login', [AuthController::class, 'login']);

// Todas las rutas siguientes exigen Token Bearer (401 si falta/inválido)
// y validación de rol por Middleware (403 si el rol no tiene permiso)
Route::middleware('auth:sanctum')->group(function () {

    // 1. POST /api/insumos -> Permitido: administrador, tecnico (CanRegisterSupplies)
    Route::post('/insumos', [InsumoController::class, 'registrarInsumo'])
        ->middleware(['can.register.supplies', 'check.method:registrarInsumo']);

    // 2. GET /api/insumos/mantenimiento/{id_mantenimiento} -> Permitido: administrador, tecnico, supervisor_mantenimiento
    Route::get('/insumos/mantenimiento/{id_mantenimiento}', [InsumoController::class, 'consultarReporteCostos'])
        ->middleware(['check.method:consultarReporteCostos']);

    // 3. POST /api/insumos/{id}/pagar -> Permitido: administrador, analista_financiero (CanApproveCosts)
    Route::post('/insumos/{id}/pagar', [InsumoController::class, 'pagarInsumo'])
        ->middleware(['can.approve.costs', 'check.method:pagarInsumo']);

    // 4. GET /api/autorizacion-cierre/{id_mantenimiento} -> Permitido: administrador, analista_financiero, supervisor_mantenimiento
    Route::get('/autorizacion-cierre/{id_mantenimiento}', [InsumoController::class, 'verificarAutorizacionCierre'])
        ->middleware(['check.method:verificarAutorizacionCierre']);

    // Verificación directa del middleware IsAdministrator
    Route::get('/admin/verificacion', function () {
        return response()->json(['mensaje' => 'Perfil Administrador verificado']);
    })->middleware('is.admin');
});
