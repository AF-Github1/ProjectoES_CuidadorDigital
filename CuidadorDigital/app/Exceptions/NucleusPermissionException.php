<?php

namespace App\Exceptions;

use Throwable;

class NucleusPermissionException extends DomainException
{
    protected int $statusCode = 403;

    public function __construct(
        string $message = 'Não tem permissão para realizar esta ação neste núcleo.',
        ?int $statusCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
