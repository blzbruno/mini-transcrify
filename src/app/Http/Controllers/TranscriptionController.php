<?php

namespace App\Http\Controllers;

use App\Actions\ProcessTranscription;
use App\Enums\TranscriptionStatus;
use App\Http\Requests\StoreTranscriptionRequest;
use App\Http\Resources\TranscriptionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
class TranscriptionController extends Controller
{
  
    public function index(Request $request): AnonymousResourceCollection
    {
        // Parte SEMPRE das transcrições do usuário logado. É isso que
        // impede um cliente de listar o que é de outro.
        $transcriptions = $request->user()
            ->transcriptions()
            ->latest()          // mais recentes primeiro (ordena por created_at)
            ->paginate(20);     // nunca devolva uma lista sem limite

        return TranscriptionResource::collection($transcriptions);
    }

    // Ao tipar o parâmetro como StoreTranscriptionRequest, o Laravel roda a
    // validação antes de entrar aqui. Se falhar, responde 422 e este método
    // nem é executado.
    //
    // O segundo parâmetro também é resolvido pelo container: o Laravel cria
    // o ProcessTranscription já com o Transcriber dentro.
    public function store(StoreTranscriptionRequest $request, ProcessTranscription $process): JsonResponse
    {
        $file = $request->file('audio');
        $path = $file->store('audios');

        $transcription = $request->user()->transcriptions()->create([
            'original_filename' => $file->getClientOriginalName(),
            'path' => $path,
            'status' => TranscriptionStatus::Pending,
        ]);

        // Por enquanto roda dentro da requisição (síncrono).
        // Na fase de filas, esta linha vira o despacho de um job.
        $process->handle($transcription);

        return (new TranscriptionResource($transcription))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
