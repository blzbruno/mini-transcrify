<?php

use App\Enums\TranscriptionStatus;
use App\Models\Transcription;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('allows the frontend origin in the preflight', function () {
    $this->withHeaders([
        'Origin' => 'http://localhost:5173',
        'Access-Control-Request-Method' => 'POST',
    ])->options('/api/transcriptions')
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
});

it('does not allow an unknown origin', function () {
    $response = $this->withHeaders([
        'Origin' => 'http://site-malicioso.test',
        'Access-Control-Request-Method' => 'POST',
    ])->options('/api/transcriptions');

    // Com uma única origem configurada, o Laravel sempre responde
    // "Access-Control-Allow-Origin: http://localhost:5173", seja quem for que pergunte.
    // Quem bloqueia é o NAVEGADOR: o site malicioso vê uma origem diferente da dele
    // e descarta a resposta. O que importa é nunca devolver a origem de quem pediu.
    expect($response->headers->get('Access-Control-Allow-Origin'))
        ->not->toBe('http://site-malicioso.test');
});

it('tells the frontend when a transcription can be deleted', function () {
    $user = User::factory()->create();
    $pronta = Transcription::factory()->for($user)->create(['status' => TranscriptionStatus::Done]);
    $emProcesso = Transcription::factory()->for($user)->create(['status' => TranscriptionStatus::Processing]);
    Sanctum::actingAs($user);

    $this->getJson("/api/transcriptions/{$pronta->id}")->assertJsonPath('data.can_delete', true);
    $this->getJson("/api/transcriptions/{$emProcesso->id}")->assertJsonPath('data.can_delete', false);
});

it('answers errors in JSON even without the Accept header', function () {
    // get() e não getJson(): simula um fetch que esqueceu o Accept.
    $this->get('/api/me')
        ->assertUnauthorized()
        ->assertJson(['message' => 'Unauthenticated.']);
});
