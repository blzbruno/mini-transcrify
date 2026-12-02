<?php

namespace App\Actions;

use App\Contracts\Transcriber;
use App\Enums\TranscriptionStatus;
use App\Models\Transcription;
use App\Models\User;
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
            $result = $this->transcriber->transcribe(Storage::path($transcription->path));

            // Arredonda para cima: 90 segundos cobram 2 minutos, 61 também.
            $minutes = (int) ceil($result->durationSeconds / 60);

            // Tudo aqui dentro é uma unidade. Se qualquer linha lançar exceção,
            // o Laravel desfaz as gravações feitas até ali (rollback).
            DB::transaction(function () use ($transcription, $result, $minutes) {
                // Busca o usuário DIRETO no banco, travando a linha até o fim da transação.
                // Não usamos $transcription->user porque esse valor pode ter sido carregado
                // antes e estar desatualizado, e não está travado.
                $user = User::whereKey($transcription->user_id)->lockForUpdate()->firstOrFail();

                if ($user->minutes_balance < $minutes) {
                    // Lançar exceção desfaz a transação: nada é debitado.
                    // O catch lá embaixo marca a transcrição como failed com esta mensagem.
                    throw new RuntimeException(
                        "Saldo insuficiente: a transcrição usa {$minutes} min e o saldo é {$user->minutes_balance} min."
                    );
                }

                // decrement gera "UPDATE users SET minutes_balance = minutes_balance - 2",
                // a conta é feita pelo próprio banco, não pelo PHP.
                $user->decrement('minutes_balance', $minutes);

                $transcription->update([
                    'status' => TranscriptionStatus::Done,
                    'text' => $result->text,
                    'duration_seconds' => $result->durationSeconds,
                ]);
            });
        } catch (Throwable $e) {
            // Qualquer falha (fornecedor, saldo, banco) termina aqui, fora da transação,
            // então o status failed é gravado mesmo que a transação tenha sido desfeita.
            //
            // A transação desfez o BANCO, mas não este objeto em memória.
            // refresh() relê a linha do banco (status processing, text e duration nulos)
            // e descarta tudo o que foi atribuído ao objeto dentro da transação,
            // tenha sido salvo e desfeito (caminho 2) ou não salvo (caminho 1).
            $transcription->refresh();

            $transcription->update([
                'status' => TranscriptionStatus::Failed,
                'error' => $e->getMessage(),
            ]);
        }

        return $transcription;
    }
}
