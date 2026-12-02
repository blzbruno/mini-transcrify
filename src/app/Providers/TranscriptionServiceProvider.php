<?php

namespace App\Providers;

use App\Contracts\Transcriber;
use App\Services\Transcription\FakeTranscriber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
}
