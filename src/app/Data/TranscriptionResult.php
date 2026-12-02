<?php

namespace App\Data;

// DTO imutável: carrega o resultado entre as camadas. Substitui um array
// ['text' => ..., 'duration' => ...], em que ninguém sabe quais chaves
// existem sem abrir o código que o montou.
final readonly class TranscriptionResult
{
    public function __construct(
        public string $text,
        public int $durationSeconds,
    ) {}
}
