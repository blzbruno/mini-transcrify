<?php

use App\Models\User;

it('registers a user and returns a token', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Ana',
        'email' => 'ana@teste.com',
        'password' => 'senha12345',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['user' => ['id', 'email'], 'token']);

    // A senha nunca é gravada em texto puro.
    expect(User::first()->password)->not->toBe('senha12345');
});

it('rejects a duplicated email', function () {
    User::factory()->create(['email' => 'ana@teste.com']);

    $this->postJson('/api/register', [
        'name' => 'Outra Ana',
        'email' => 'ana@teste.com',
        'password' => 'senha12345',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('gives the same answer for unknown email and wrong password', function () {
    User::factory()->create(['email' => 'ana@teste.com', 'password' => 'senha12345']);

    $emailErrado = $this->postJson('/api/login', ['email' => 'nao@existe.com', 'password' => 'senha12345']);
    $senhaErrada = $this->postJson('/api/login', ['email' => 'ana@teste.com', 'password' => 'outra']);

    // Respostas idênticas: ninguém descobre quais e-mails estão cadastrados.
    $emailErrado->assertUnprocessable();
    expect($emailErrado->json())->toBe($senhaErrada->json());
});

it('blocks protected routes without a token', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});
