<?php

namespace App\Actions;

use App\Contracts\Transcriber;
use App\Enums\TranscriptionStatus;
use App\Models\Transcription;
use App\Models\User;
use App\Support\Billing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class ProcessTranscription
{
    public function __construct(private Transcriber $transcriber) {}

    public function handle(Transcription $transcription): Transcription
    {
        $transcription->update(['status' => TranscriptionStatus::Processing]);

        try {
            // Cobra pela duração medida no upload, não pela do fornecedor.
            $seconds = $transcription->duration_seconds
                ?? throw new RuntimeException('A duração do áudio não foi medida.');
            $minutes = Billing::minutesFor($seconds);

            $result = $this->transcriber->transcribe(Storage::path($transcription->path));

            DB::transaction(function () use ($transcription, $result, $minutes) {
                // Segunda checagem, a garantia: lê o saldo atual com a linha travada.
                $user = User::whereKey($transcription->user_id)->lockForUpdate()->firstOrFail();

                if ($user->minutes_balance < $minutes) {
                    throw new RuntimeException(
                        "Saldo insuficiente: a transcrição usa {$minutes} min e o saldo é {$user->minutes_balance} min."
                    );
                }

                $user->decrement('minutes_balance', $minutes);

                $transcription->update([
                    'status' => TranscriptionStatus::Done,
                    'text' => $result->text,
                ]);
            });
        } catch (Throwable $e) {
            // A transação desfaz o banco, não este objeto em memória: relê do banco.
            $transcription->refresh();

            $transcription->update([
                'status' => TranscriptionStatus::Failed,
                'error' => $e->getMessage(),
            ]);
        }

        return $transcription;
    }
}
