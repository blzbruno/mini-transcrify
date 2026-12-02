<?php

namespace App\Providers;

use App\Contracts\Transcriber;
use App\Services\Transcription\FakeTranscriber;
use Illuminate\Support\ServiceProvider;

// Provider dedicado à transcrição: tudo o que o container precisa saber
// sobre esse domínio fica aqui, e o AppServiceProvider continua limpo.
// Ele está registrado em bootstrap/providers.php.
class TranscriptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // "Sempre que alguém pedir um Transcriber, entregue um FakeTranscriber."
        // É a ÚNICA linha do sistema que sabe qual implementação está em uso.
        // Para ir para a OpenAI, você muda só aqui.
        $this->app->bind(Transcriber::class, FakeTranscriber::class);
    }
}
