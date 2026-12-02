<?php

namespace App\Services\Transcription;

use App\Contracts\Transcriber;
use App\Data\TranscriptionResult;

// Implementação para desenvolvimento e testes: não chama nenhuma API,
// não custa nada e responde na hora.
final class FakeTranscriber implements Transcriber
{
    public function transcribe(string $absolutePath): TranscriptionResult
    {
        return new TranscriptionResult(
            text: 'Texto de exemplo gerado pelo transcritor falso.',
            durationSeconds: 90,
        );
    }
}
