<?php

namespace App\Policies;

use App\Enums\TranscriptionStatus;
use App\Models\Transcription;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TranscriptionPolicy
{
    // Quem pode VER uma transcrição: só o dono.
    public function view(User $user, Transcription $transcription): Response
    {
        // denyAsNotFound responde 404, e não 403. Um 403 confirmaria ao Leo
        // que a transcrição 5 existe e é de outra pessoa; o 404 não revela nada.
        return $user->id === $transcription->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    // Quem pode APAGAR: o dono, e só se ela não estiver em processamento.
    public function delete(User $user, Transcription $transcription): Response
    {
        if ($user->id !== $transcription->user_id) {
            return Response::denyAsNotFound();
        }

        // Aqui é 403 de propósito: o dono sabe que ela existe,
        // e precisa saber por que não pode apagar agora.
        if ($transcription->status === TranscriptionStatus::Processing) {
            return Response::deny('A transcrição está sendo processada e não pode ser apagada agora.');
        }

        return Response::allow();
    }

    // Reprocessar: só o dono, e só o que falhou.
    public function retry(User $user, Transcription $transcription): Response
    {
        if ($user->id !== $transcription->user_id) {
            return Response::denyAsNotFound();
        }

        // 409 Conflict: o pedido é válido, mas conflita com o estado atual do recurso.
        if ($transcription->status !== TranscriptionStatus::Failed) {
            return Response::denyWithStatus(409, 'Só é possível reprocessar transcrições que falharam.');
        }

        return Response::allow();
    }
}
