<?php

namespace App\Services\Transcription;

use App\Contracts\Transcriber;
use App\Data\TranscriptionResult;
use Illuminate\Support\Facades\Http;

final class OpenAiTranscriber implements Transcriber
{
    // Chave e modelo chegam pelo construtor, montados pelo provider.
    // A classe não lê config() nem .env: assim fica fácil testar com valores falsos.
    public function __construct(
        private string $apiKey,
        private string $model,
        private int $timeoutSeconds = 120,
    ) {}

    public function transcribe(string $absolutePath): TranscriptionResult
    {
        $response = Http::withToken($this->apiKey)
            // Sem timeout, uma API travada prenderia este processo indefinidamente.
            ->timeout($this->timeoutSeconds)
            // fopen envia o arquivo como stream, sem carregar os 25 MB na memória.
            ->attach('file', fopen($absolutePath, 'r'), basename($absolutePath))
            ->post('https://api.openai.com/v1/audio/transcriptions', [
                'model' => $this->model,
            ])
            // throw(): resposta 4xx ou 5xx vira exceção. Sem isso, um erro 401
            // voltaria como resposta "normal" e o código seguiria com text vazio.
            ->throw();

        return new TranscriptionResult(text: (string) $response->json('text'));
    }
}
