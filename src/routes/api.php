<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TranscriptionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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

    // O upload separado, para receber o limite. Só ele chama a API paga
    // (a partir da etapa 3); listar e ver não custam nada, então não precisam.
    // O name() mantém o mesmo nome que o apiResource daria ("transcriptions.store").
    Route::post('/transcriptions', [TranscriptionController::class, 'store'])
        ->middleware('throttle:uploads')
        ->name('transcriptions.store');

    // Mesmo limite do upload: reprocessar também chama a API paga.
    Route::post('/transcriptions/{transcription}/retry', [TranscriptionController::class, 'retry'])
        ->middleware('throttle:uploads')
        ->name('transcriptions.retry');

    // apiResource registra de uma vez as rotas padrão de um CRUD de API.
    // only() limita às que já estão implementadas. O 'update' entra quando
    // a etapa 0 (renomear) for feita.
    Route::apiResource('transcriptions', TranscriptionController::class)
        ->only(['index', 'show', 'destroy']);
});
