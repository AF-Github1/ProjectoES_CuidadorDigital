<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

abstract class DomainException extends RuntimeException
{
    protected int $statusCode = 422;

    public function __construct(string $message = '', ?int $statusCode = null, ?Throwable $previous = null)
    {
        if ($statusCode !== null) {
            $this->statusCode = $statusCode;
        }

        parent::__construct($message, 0, $previous);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
