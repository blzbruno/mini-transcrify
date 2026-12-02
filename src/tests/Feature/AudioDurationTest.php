<?php

use App\Services\Audio\AudioDuration;
use App\Support\Billing;
use Illuminate\Support\Facades\Process;

// Fica em Feature, e não em Unit, porque usa a facade Process, que precisa
// da aplicação Laravel. O ffprobe é simulado: cada caso devolve a saída
// que o ffprobe real daria para aquele arquivo.

it('rounds the measured duration to the nearest second', function (string $ffprobe, int $seconds, int $minutes) {
    Process::fake(['*' => Process::result(output: $ffprobe)]);

    $measured = app(AudioDuration::class)->seconds('/tmp/qualquer.mp3');

    expect($measured)->toBe($seconds)
        ->and(Billing::minutesFor($measured))->toBe($minutes);
})->with([
    // Os dois primeiros são leituras reais do ffprobe em MP3 gerados com o ffmpeg:
    // o preenchimento do último bloco não pode virar um minuto a mais.
    'mp3 de 3 minutos (180,072 s)' => ['180.072000', 180, 3],
    'mp3 de 30 segundos (30,096 s)' => ['30.096000', 30, 1],
    'meio segundo arredonda para cima' => ['95.5', 96, 2],
    'passou de um minuto de verdade' => ['61.4', 61, 2],
    // Sem o mínimo de 1 s, este áudio seria transcrito de graça.
    'áudio curtíssimo cobra 1 minuto' => ['0.3', 1, 1],
]);

it('refuses a file the ffprobe cannot read', function () {
    Process::fake(['*' => Process::result(output: '', exitCode: 1)]);

    app(AudioDuration::class)->seconds('/tmp/quebrado.mp3');
})->throws(RuntimeException::class, 'Não foi possível ler a duração do áudio.');
