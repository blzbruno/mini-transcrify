<?php

namespace App\Http\Controllers;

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
    public function store(StoreTranscriptionRequest $request): JsonResponse
    {
        $file = $request->file('audio');

        // Salva no disco padrão com um nome aleatório e devolve o caminho.
        // Nome aleatório evita que dois "audio.mp3" se sobrescrevam e que
        // alguém adivinhe o arquivo de outro usuário.
        $path = $file->store('audios');

        // create() pela relação preenche o user_id sozinho.
        $transcription = $request->user()->transcriptions()->create([
            'original_filename' => $file->getClientOriginalName(),
            'path' => $path,
            // O banco tem default 'pending', mas o objeto em memória não sabe
            // disso. Definindo aqui, o JSON de resposta já sai com o status.
            'status' => TranscriptionStatus::Pending,
        ]);

        return (new TranscriptionResource($transcription))
            ->response()
            ->setStatusCode(201);   // 201 Created: recurso novo criado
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
