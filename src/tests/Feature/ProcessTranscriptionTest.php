<?php

use App\Actions\ProcessTranscription;
use App\Enums\TranscriptionStatus;
use App\Models\Transcription;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake();
    Process::fake(['*' => Process::result(output: '95.5')]);
});

it('fails without charging when the balance is not enough at processing time', function () {
    // Cenário da corrida: o upload passou pela primeira checagem, mas outra
    // transcrição gastou o saldo antes do débito. A segunda checagem (com lock) barra.
    $user = User::factory()->create(['minutes_balance' => 1]);
    $t = Transcription::factory()->for($user)->create(['duration_seconds' => 180]);

    app(ProcessTranscription::class)->handle($t);

    expect($t->fresh()->status)->toBe(TranscriptionStatus::Failed)
        ->and($t->fresh()->text)->toBeNull()
        ->and($user->fresh()->minutes_balance)->toBe(1);
});

it('does not deliver the text when saving fails inside the transaction', function () {
    // Caminho 1 do bug: o save falha ANTES de gravar.
    // O evento "saving" roda antes do UPDATE e lança a exceção.
    Transcription::saving(function (Transcription $t) {
        if ($t->status === TranscriptionStatus::Done) {
            throw new RuntimeException('falha simulada antes de gravar');
        }
    });

    assertFailedWithoutChargingNorText();
});

it('does not deliver the text when the transaction fails after saving', function () {
    // Caminho 2 do bug: o UPDATE acontece e a falha vem DEPOIS, ainda na transação.
    // O rollback apaga o texto do banco, mas o objeto em memória ainda o tem.
    Transcription::saved(function (Transcription $t) {
        if ($t->status === TranscriptionStatus::Done) {
            // O Eloquent dispara o "saved" ANTES de marcar os valores gravados como
            // originais (syncOriginal() vem logo depois, no finishSave). Sem esta linha,
            // o objeto ainda estaria "sujo" e o teste simularia o caminho 1 de novo:
            // passaria até com discardChanges() no lugar do refresh().
            // Chamando aqui, o objeto fica como no caminho 2 real: gravado, sem
            // alterações pendentes, e com o texto em memória.
            $t->syncOriginal();

            throw new RuntimeException('falha simulada depois de gravar');
        }
    });

    assertFailedWithoutChargingNorText();
});

// Função auxiliar: o mesmo upload e as mesmas conferências para os dois caminhos.
function assertFailedWithoutChargingNorText(): void
{
    $user = User::factory()->create(['minutes_balance' => 10]);
    Sanctum::actingAs($user);

    $response = test()->postJson('/api/transcriptions', [
        'audio' => UploadedFile::fake()->create('a.mp3', 100, 'audio/mpeg'),
    ]);

    // Na RESPOSTA: falhou e não trouxe o texto.
    $response->assertCreated()
        ->assertJsonPath('data.status', 'failed')
        ->assertJsonPath('data.text', null);

    // No BANCO: o mesmo, e o saldo intacto.
    expect(Transcription::first()->text)->toBeNull()
        ->and($user->fresh()->minutes_balance)->toBe(10);
}
