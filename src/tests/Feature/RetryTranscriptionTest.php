<?php

use App\Enums\TranscriptionStatus;
use App\Models\Transcription;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Escritos ANTES do código (TDD, fase vermelha). Cada teste descreve uma
// regra do retry; se algum passasse antes de a rota existir, estaria testando nada.

it('reprocesses a failed transcription and charges it', function () {
    $user = User::factory()->create(['minutes_balance' => 10]);
    $t = Transcription::factory()->for($user)->create([
        'status' => TranscriptionStatus::Failed,
        'error' => 'erro antigo',
        'duration_seconds' => 90,
    ]);
    Sanctum::actingAs($user);

    $this->postJson("/api/transcriptions/{$t->id}/retry")
        ->assertOk()
        ->assertJsonPath('data.status', 'done')
        ->assertJsonPath('data.error', null);

    expect($user->fresh()->minutes_balance)->toBe(8);
});

it('hides another user transcription', function () {
    $t = Transcription::factory()->create(['status' => TranscriptionStatus::Failed]);
    Sanctum::actingAs(User::factory()->create());

    $this->postJson("/api/transcriptions/{$t->id}/retry")->assertNotFound();
});

it('only retries failed transcriptions', function () {
    $user = User::factory()->create();
    $t = Transcription::factory()->for($user)->create(['status' => TranscriptionStatus::Done]);
    Sanctum::actingAs($user);

    $this->postJson("/api/transcriptions/{$t->id}/retry")
        ->assertStatus(409)
        ->assertJsonPath('message', 'Só é possível reprocessar transcrições que falharam.');
});

it('refuses when the balance does not cover the audio', function () {
    $user = User::factory()->create(['minutes_balance' => 1]);
    $t = Transcription::factory()->for($user)->create([
        'status' => TranscriptionStatus::Failed,
        'duration_seconds' => 180,
    ]);
    Sanctum::actingAs($user);

    $this->postJson("/api/transcriptions/{$t->id}/retry")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('audio');

    expect($t->fresh()->status)->toBe(TranscriptionStatus::Failed);
});
