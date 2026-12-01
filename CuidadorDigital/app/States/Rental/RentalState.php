<?php

namespace App\States\Rental;

use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Models\RentalRecord;
use Carbon\CarbonInterface;

abstract class RentalState
{
    public function __construct(
        protected RentalRecord $rental
    ) {}

    abstract public function name(): RentalStatus;

    public function label(): string
    {
        return $this->name()->label();
    }

    abstract public function badgeColor(): string;

    abstract public function allowedActions(): array;

    public function can(string $action): bool
    {
        return in_array($action, $this->allowedActions(), true);
    }

    public function pay(): void
    {
        throw new InvalidRentalTransition("Não é possível pagar um aluguer no estado \"{$this->label()}\".");
    }

    public function deliver(): void
    {
        throw new InvalidRentalTransition("Não é possível entregar um aluguer no estado \"{$this->label()}\".");
    }

    public function return(CarbonInterface $date): void
    {
        throw new InvalidRentalTransition("Não é possível devolver um aluguer no estado \"{$this->label()}\".");
    }

    public function extend(CarbonInterface $newUntil, float $extraPrice): void
    {
        throw new InvalidRentalTransition("Não é possível prolongar um aluguer no estado \"{$this->label()}\".");
    }

    public function cancel(): void
    {
        throw new InvalidRentalTransition("Não é possível cancelar um aluguer no estado \"{$this->label()}\".");
    }
}
