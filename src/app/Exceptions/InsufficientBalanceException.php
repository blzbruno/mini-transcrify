<?php

namespace App\Exceptions;

use RuntimeException;

// Um tipo próprio para "saldo insuficiente". Existe para o catch poder separar
// os erros que o cliente deve ver como estão (este) dos erros técnicos,
// que viram mensagem genérica para o cliente e detalhe no log.
final class InsufficientBalanceException extends RuntimeException {}
