<?php

namespace App\Commands\Contracts;

interface Command
{
    public function execute(): mixed;
}
