<?php

namespace App\Data;

// DTO imutável: carrega o resultado entre as camadas. Substitui um array
// ['text' => ...], em que ninguém sabe quais chaves existem sem abrir
// o código que o montou.
final readonly class TranscriptionResult
{
    // Só o texto. A duração é medida por nós no upload (AudioDuration),
    // e não depende do que cada fornecedor devolve.
    public function __construct(
        public string $text,
    ) {}
}
