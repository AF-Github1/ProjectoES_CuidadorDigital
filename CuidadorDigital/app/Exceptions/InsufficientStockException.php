<?php

namespace App\Exceptions;

use Throwable;

class InsufficientStockException extends DomainException
{
    protected int $statusCode = 422;

    public function __construct(
        string $message = 'Stock insuficiente para registar esta toma de medicação.',
        ?int $statusCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
