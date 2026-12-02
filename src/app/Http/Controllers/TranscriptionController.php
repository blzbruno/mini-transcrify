<?php

namespace App\Http\Controllers;

use App\Actions\ProcessTranscription;
use App\Enums\TranscriptionStatus;
use App\Http\Requests\StoreTranscriptionRequest;
use App\Http\Resources\TranscriptionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Models\Transcription;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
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

    // ROUTE MODEL BINDING: o gerador criou "show(string $id)". Trocando para
    // "Transcription $transcription", o Laravel busca o registro pelo id da URL
    // sozinho e responde 404 se não existir. O nome da variável precisa ser igual
    // ao parâmetro da rota ({transcription}), senão a busca não acontece.
    public function show(Transcription $transcription): TranscriptionResource
    {
        // Roda TranscriptionPolicy::view(). Se negar, interrompe aqui com 404.
        Gate::authorize('view', $transcription);

        return new TranscriptionResource($transcription);
    }

    public function destroy(Transcription $transcription): Response
    {
        // Roda TranscriptionPolicy::delete(): 404 se não for o dono, 403 se estiver processando.
        Gate::authorize('delete', $transcription);

        // Primeiro o registro, depois o arquivo. Se apagar o arquivo falhar,
        // sobra um arquivo órfão no disco (incômodo, mas inofensivo). Na ordem
        // inversa, uma falha deixaria um registro apontando para um áudio que não existe.
        $transcription->delete();
        Storage::delete($transcription->path);

        // 204 No Content: deu certo e não há nada para devolver.
        return response()->noContent();
    }
}
