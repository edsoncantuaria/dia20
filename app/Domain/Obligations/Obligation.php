<?php

namespace App\Domain\Obligations;

use DateTimeImmutable;

final readonly class Obligation
{
    public function __construct(
        public ObligationKind $kind,
        public string $competence,
        public DateTimeImmutable $nominalDueDate,
        public bool $fallsOnNonBusinessDay,
        public DateTimeImmutable $nextBusinessDay,
    ) {}

    public function dueDateLabel(): string
    {
        return $this->nominalDueDate->format('d/m/Y');
    }

    public function nextBusinessDayLabel(): string
    {
        return $this->nextBusinessDay->format('d/m/Y');
    }
}
