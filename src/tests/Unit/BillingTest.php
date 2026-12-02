<?php

use App\Support\Billing;

// Fica em Unit e não sobe o Laravel: Billing é uma função pura.
// Um teste, vários casos. Cada linha do dataset vira uma execução,
// e o nome de cada caso aparece no relatório se ele falhar.
it('charges whole minutes rounding up', function (int $seconds, int $minutes) {
    expect(Billing::minutesFor($seconds))->toBe($minutes);
})->with([
    'um segundo' => [1, 1],
    'exatamente um minuto' => [60, 1],
    'um segundo a mais' => [61, 2],
    'noventa e seis segundos' => [96, 2],
    'uma hora' => [3600, 60],
]);
