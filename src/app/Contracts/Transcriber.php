<?php

namespace App\Contracts;

use App\Data\TranscriptionResult;

// A interface diz O QUE um transcritor faz, sem dizer COMO.
// Qualquer fornecedor que implemente este método pode ser usado
// pelo sistema sem alterar mais nada.
interface Transcriber
{
    /** Recebe o caminho absoluto de um áudio e devolve o texto. */
    public function transcribe(string $absolutePath): TranscriptionResult;
}
