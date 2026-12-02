<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TranscriptionController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Rotas públicas: quem ainda não tem token precisa conseguir chegar aqui.
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Tudo dentro deste grupo exige token válido. O middleware auth:sanctum
// responde 401 antes de o controller ser chamado. É aqui que as rotas de
// transcrição vão entrar na próxima etapa.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', fn (Request $request) => $request->user());
        // apiResource registra de uma vez as rotas padrão de um CRUD de API.
    // only() limita às duas que já estão implementadas.
    Route::apiResource('transcriptions', TranscriptionController::class)
        ->only(['index', 'store', 'show', 'destroy']);
});