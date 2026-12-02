<?php

namespace App\Providers;

use App\Contracts\Transcriber;
use App\Services\Transcription\FakeTranscriber;
use App\Services\Transcription\OpenAiTranscriber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

// Provider dedicado à transcrição: tudo o que o container precisa saber
// sobre esse domínio fica aqui, e o AppServiceProvider continua limpo.
// Ele está registrado em bootstrap/providers.php.
//
// É o único lugar que lê a configuração e decide qual transcritor o sistema usa.
// Controller, ação e testes só pedem "um Transcriber".
class TranscriptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Uma closure em vez do nome da classe: a escolha só acontece quando
        // alguém pede um Transcriber, lendo a configuração daquele momento.
        $this->app->bind(Transcriber::class, function () {
            return match (config('services.transcriber.driver')) {
                'openai' => $this->openAi(),
                default => new FakeTranscriber(),
            };
        });
    }

    // O limite fica no boot(), e não no register(), porque ele usa o RateLimiter,
    // que é outro serviço do container. No register() os providers ainda estão
    // se registrando; no boot() tudo já está disponível.
    public function boot(): void
    {
        // Um limite com nome ("uploads") para usar na rota.
        // by(): a contagem é separada por usuário. Sem usuário (não deveria acontecer
        // numa rota com auth:sanctum), cai no IP como reserva.
        RateLimiter::for('uploads', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    }

    private function openAi(): OpenAiTranscriber
    {
        $key = config('services.openai.key');

        // Falha alto e cedo: configuração errada deve aparecer como erro claro,
        // não como 401 da OpenAI escondido no meio de uma transcrição.
        if (blank($key)) {
            throw new RuntimeException('TRANSCRIBER_DRIVER=openai, mas OPENAI_API_KEY está vazia.');
        }

        return new OpenAiTranscriber(
            apiKey: $key,
            model: (string) config('services.openai.transcription_model'),
        );
    }
}
