<?php

namespace App\Exceptions;

use Throwable;

class InvalidInviteTokenException extends DomainException
{
    protected int $statusCode = 422;

    public function __construct(
        string $message = 'O convite é inválido, expirou ou já foi utilizado.',
        ?int $statusCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
