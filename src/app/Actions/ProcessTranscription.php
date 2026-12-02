<?php

namespace App\Actions;

use App\Contracts\Transcriber;
use App\Enums\TranscriptionStatus;
use App\Models\Transcription;
use Illuminate\Support\Facades\Storage;
use Throwable;

// Regra de negócio fora do controller. Na fase de filas, esta mesma
// classe será chamada por um job, sem reescrever nada.
final class ProcessTranscription
{
    // O Laravel vê que o construtor pede um Transcriber, consulta o container
    // e injeta o FakeTranscriber. Você nunca escreve "new FakeTranscriber()".
    public function __construct(private Transcriber $transcriber) {}

    public function handle(Transcription $transcription): Transcription
    {
        $transcription->update(['status' => TranscriptionStatus::Processing]);

        try {
            // Storage::path() converte o caminho relativo salvo no banco
            // no caminho absoluto do arquivo dentro do container.
            $result = $this->transcriber->transcribe(Storage::path($transcription->path));

            $transcription->update([
                'status' => TranscriptionStatus::Done,
                'text' => $result->text,
                'duration_seconds' => $result->durationSeconds,
            ]);
        } catch (Throwable $e) {
            // Se o fornecedor falhar, o registro não fica preso em "processing":
            // status e motivo ficam gravados para diagnóstico.
            $transcription->update([
                'status' => TranscriptionStatus::Failed,
                'error' => $e->getMessage(),
            ]);
        }

        return $transcription;
    }
}
