<?php

use App\Services\Transcription\OpenAiTranscriber;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    // Rede de segurança: qualquer requisição HTTP sem fake definido lança erro.
    // Garante que nenhum teste chame a OpenAI de verdade por engano.
    Http::preventStrayRequests();

    $this->audio = tempnam(sys_get_temp_dir(), 'audio');
    file_put_contents($this->audio, 'conteúdo falso de áudio');
});

it('sends the audio with the key and model and returns the text', function () {
    Http::fake(['api.openai.com/*' => Http::response(['text' => 'olá mundo'], 200)]);

    $result = (new OpenAiTranscriber('chave-teste', 'gpt-transcribe'))->transcribe($this->audio);

    expect($result->text)->toBe('olá mundo');

    Http::assertSent(fn ($request) =>
        $request->url() === 'https://api.openai.com/v1/audio/transcriptions'
        && $request->hasHeader('Authorization', 'Bearer chave-teste')
    );
});

it('throws when the API answers with an error', function () {
    Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'invalid key']], 401)]);

    (new OpenAiTranscriber('chave-errada', 'gpt-transcribe'))->transcribe($this->audio);
})->throws(RequestException::class);
