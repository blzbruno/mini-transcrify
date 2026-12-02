<?php

use App\Enums\TranscriptionStatus;
use App\Models\Transcription;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

it('hides another user transcription as not found', function () {
    $dono = User::factory()->create();
    $t = Transcription::factory()->for($dono)->create();

    Sanctum::actingAs(User::factory()->create());   // o intruso

    $this->getJson("/api/transcriptions/{$t->id}")->assertNotFound();
    $this->deleteJson("/api/transcriptions/{$t->id}")->assertNotFound();

    // Continua no banco: a tentativa de apagar não teve efeito.
    expect(Transcription::find($t->id))->not->toBeNull();
});

it('answers the same for a foreign id and a missing id', function () {
    $t = Transcription::factory()->create();          // de outro usuário
    Sanctum::actingAs(User::factory()->create());

    $alheio = $this->getJson("/api/transcriptions/{$t->id}");
    $inexistente = $this->getJson('/api/transcriptions/999999');

    // Mesmo status E mesmo corpo. Se o corpo for diferente, dá para
    // descobrir quais ids existem só comparando as respostas.
    expect($alheio->status())->toBe($inexistente->status())
        ->and($alheio->json())->toBe($inexistente->json());
});

it('forbids deleting a transcription being processed', function () {
    $dono = User::factory()->create();
    $t = Transcription::factory()->for($dono)->create(['status' => TranscriptionStatus::Processing]);
    Sanctum::actingAs($dono);

    $this->deleteJson("/api/transcriptions/{$t->id}")->assertForbidden();
});

it('deletes the record and the file', function () {
    Storage::fake();
    $dono = User::factory()->create();
    $t = Transcription::factory()->for($dono)->create([
        'status' => TranscriptionStatus::Done,
        'path' => 'audios/arquivo.mp3',
    ]);
    Storage::put('audios/arquivo.mp3', 'conteúdo');
    Sanctum::actingAs($dono);

    $this->deleteJson("/api/transcriptions/{$t->id}")->assertNoContent();

    expect(Transcription::find($t->id))->toBeNull();
    Storage::assertMissing('audios/arquivo.mp3');
});
