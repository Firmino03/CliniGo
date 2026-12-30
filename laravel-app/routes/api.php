<?php

use App\Http\Controllers\Api\V1\MedicoController;
use App\Http\Controllers\Api\V1\EspecialidadeController;
use App\Http\Controllers\Api\V1\PacienteController;
use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', fn (Request $request) => $request->user());
        Route::apiResource('pacientes', PacienteController::class);
        Route::apiResource('especialidades', EspecialidadeController::class);
        Route::apiResource('medicos', MedicoController::class);
    });
});