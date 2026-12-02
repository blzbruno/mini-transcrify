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
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Services\Audio\AudioDuration;
use App\Support\Billing;
use Illuminate\Validation\ValidationException;
use RuntimeException;
class TranscriptionController extends Controller
{
  
    public function index(Request $request): AnonymousResourceCollection
    {
        // Só aceita valores que existem no enum. "?status=xyz" responde 422,
        // em vez de virar uma consulta que devolve lista vazia sem explicar o motivo.
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(TranscriptionStatus::class)],
        ]);

        // Parte SEMPRE das transcrições do usuário logado. É isso que
        // impede um cliente de listar o que é de outro.
        $transcriptions = $request->user()
            ->transcriptions()
            // when(): aplica o where só se o filtro veio preenchido.
            // Evita montar a consulta com if/else.
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()          // mais recentes primeiro (ordena por created_at)
            ->paginate(20)      // nunca devolva uma lista sem limite
            // Mantém o "?status=failed" nos links de próxima página.
            // Sem isso, a página 2 voltaria a mostrar todos os status.
            ->withQueryString();

        return TranscriptionResource::collection($transcriptions);
    }

    // Ao tipar o parâmetro como StoreTranscriptionRequest, o Laravel roda a
    // validação antes de entrar aqui. Se falhar, responde 422 e este método
    // nem é executado.
    //
    // O segundo parâmetro também é resolvido pelo container: o Laravel cria
    // o ProcessTranscription já com o Transcriber dentro.
    public function store(
        StoreTranscriptionRequest $request,
        AudioDuration $audioDuration,      // injetado pelo container, como o ProcessTranscription
        ProcessTranscription $process,
    ): JsonResponse {
        $file = $request->file('audio');

        // Mede o arquivo temporário do upload, ANTES de salvar e de gastar com API.
        try {
            $seconds = $audioDuration->seconds($file->getRealPath());
        } catch (RuntimeException $e) {
            // Mesmo formato de erro da validação: o front mostra embaixo do campo.
            throw ValidationException::withMessages(['audio' => [$e->getMessage()]]);
        }

        // Primeira checagem: barra cedo, sem gastar nada.
        // NÃO é a garantia: dois uploads simultâneos passam juntos por aqui.
        // A garantia é o débito com lock dentro da ProcessTranscription.
        $this->ensureBalanceCovers($request->user(), $seconds);

        $path = $file->store('audios');

        $transcription = $request->user()->transcriptions()->create([
            'original_filename' => $file->getClientOriginalName(),
            'path' => $path,
            'status' => TranscriptionStatus::Pending,
            // Duração medida por nós: é a base da cobrança.
            'duration_seconds' => $seconds,
        ]);

        // Por enquanto roda dentro da requisição (síncrono).
        // Na fase de filas, esta linha vira o despacho de um job.
        $process->handle($transcription);

        return (new TranscriptionResource($transcription))
            ->response()
            ->setStatusCode(201);
    }

    public function retry(Request $request, Transcription $transcription, ProcessTranscription $process): TranscriptionResource
    {
        Gate::authorize('retry', $transcription);

        // A Policy já garantiu que o usuário logado é o dono, então o saldo é o dele.
        // $request->user() em vez de $transcription->user: evita uma consulta a mais
        // (e o erro, se o preventLazyLoading estiver ligado).
        $this->ensureBalanceCovers($request->user(), $transcription->duration_seconds);

        // Limpa o erro anterior e volta para a fila.
        $transcription->update(['status' => TranscriptionStatus::Pending, 'error' => null]);

        $process->handle($transcription);

        return new TranscriptionResource($transcription);
    }

    // A checagem que existia igual no store e no retry, extraída na fase de
    // refatoração do TDD. Lança 422 no campo "audio", o mesmo formato de erro
    // da validação, para o front mostrar embaixo do campo nos dois casos.
    private function ensureBalanceCovers(User $user, int $seconds): void
    {
        $minutes = Billing::minutesFor($seconds);

        if ($user->minutes_balance < $minutes) {
            throw ValidationException::withMessages([
                'audio' => ["Saldo insuficiente: este áudio usa {$minutes} min e o seu saldo é {$user->minutes_balance} min."],
            ]);
        }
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
