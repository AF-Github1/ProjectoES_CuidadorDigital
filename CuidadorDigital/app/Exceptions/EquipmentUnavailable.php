<?php

namespace App\Exceptions;

use DomainException;

class EquipmentUnavailable extends DomainException
{
    public array $pins;

    public function __construct(
        array $pins = [],
        string $message = 'Um ou mais equipamentos selecionados não estão disponíveis para o período indicado.'
    ) {
        $this->pins = $pins;
        parent::__construct($message);
    }

    public function pins(): array
    {
        return $this->pins;
    }
}
