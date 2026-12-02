<?php

namespace App\Support;

// A regra de cobrança fica num lugar só. Se um dia mudar
// (cobrar por bloco de 30 segundos, por exemplo), muda aqui e vale
// tanto para a checagem no upload quanto para o débito.
final class Billing
{
    // Arredonda para cima: 61 segundos cobram 2 minutos.
    public static function minutesFor(int $seconds): int
    {
        return (int) ceil($seconds / 60);
    }
}
