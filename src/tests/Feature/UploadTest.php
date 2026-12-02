<?php

use App\Models\Transcription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    // Disco falso: os arquivos vão para uma pasta temporária, apagada no fim.
    Storage::fake();
    // ffprobe falso: qualquer comando responde "95.5" segundos.
    // O arquivo do teste não é áudio de verdade; sem isso, a medição falharia.
    Process::fake(['*' => Process::result(output: '95.5')]);
});

it('uploads, transcribes and charges the measured duration', function () {
    $user = User::factory()->create(['minutes_balance' => 10]);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/transcriptions', [
        'audio' => UploadedFile::fake()->create('reuniao.mp3', 500, 'audio/mpeg'),
    ]);

    // 95,5 s viram 96 s, que cobram 2 minutos.
    $response->assertCreated()
        ->assertJsonPath('data.status', 'done')
        ->assertJsonPath('data.duration_seconds', 96)
        ->assertJsonMissingPath('data.path');   // o caminho interno não vaza

    expect($user->fresh()->minutes_balance)->toBe(8);
    Storage::assertExists(Transcription::first()->path);
});

it('rejects a file that is not audio', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/transcriptions', [
        'audio' => UploadedFile::fake()->create('planilha.pdf', 100, 'application/pdf'),
    ])->assertUnprocessable()->assertJsonValidationErrors('audio');
});

it('rejects a file larger than 25 MB', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/transcriptions', [
        'audio' => UploadedFile::fake()->create('longo.mp3', 30000, 'audio/mpeg'),
    ])->assertUnprocessable()->assertJsonValidationErrors('audio');
});

it('rejects the upload when the balance does not cover the audio', function () {
    Process::fake(['*' => Process::result(output: '180')]);   // 3 minutos
    $user = User::factory()->create(['minutes_balance' => 1]);
    Sanctum::actingAs($user);

    $this->postJson('/api/transcriptions', [
        'audio' => UploadedFile::fake()->create('longo.mp3', 500, 'audio/mpeg'),
    ])->assertUnprocessable()->assertJsonValidationErrors('audio');

    // Nada foi criado nem cobrado.
    expect(Transcription::count())->toBe(0)
        ->and($user->fresh()->minutes_balance)->toBe(1);
});

it('lists only the logged user transcriptions', function () {
    $bruno = User::factory()->create();
    $leo = User::factory()->create();
    Transcription::factory()->for($bruno)->count(2)->create();
    Transcription::factory()->for($leo)->count(3)->create();

    Sanctum::actingAs($bruno);

    $this->getJson('/api/transcriptions')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});
