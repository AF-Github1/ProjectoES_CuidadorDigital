<?php

namespace App\Exceptions;

use DomainException;

class InvalidRentalTransition extends DomainException
{
    public function __construct(string $message = 'Esta operação não é permitida no estado atual do aluguer.')
    {
        parent::__construct($message);
    }
}
