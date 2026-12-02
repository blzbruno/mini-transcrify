<?php

namespace App\Actions;

use App\Contracts\Transcriber;
use App\Enums\TranscriptionStatus;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Transcription;
use App\Models\User;
use App\Support\Billing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
                    throw new InsufficientBalanceException(
                        "Saldo insuficiente: a transcrição usa {$minutes} min e o saldo é {$user->minutes_balance} min."
                    );
                }

                $user->decrement('minutes_balance', $minutes);

                $transcription->update([
                    'status' => TranscriptionStatus::Done,
                    'text' => $result->text,
                ]);
            });
        } catch (InsufficientBalanceException $e) {
            // Erro de negócio: a mensagem foi escrita para o cliente.
            $this->markAsFailed($transcription, $e->getMessage());
        } catch (Throwable $e) {
            // Erro técnico: o detalhe (resposta da OpenAI, caminho de arquivo, SQL)
            // vai para o log. O cliente recebe uma mensagem genérica.
            Log::error('Falha ao processar transcrição', [
                'transcription_id' => $transcription->id,
                'exception' => $e,
            ]);

            $this->markAsFailed($transcription, 'Não foi possível transcrever o áudio. Tente novamente mais tarde.');
        }

        return $transcription;
    }

    private function markAsFailed(Transcription $transcription, string $message): void
    {
        // A transação desfaz o banco, não este objeto em memória: relê do banco.
        $transcription->refresh();

        $transcription->update([
            'status' => TranscriptionStatus::Failed,
            'error' => $message,
        ]);
    }
}
