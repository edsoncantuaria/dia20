<?php

namespace App\Domain\Obligations;

use Carbon\CarbonImmutable;
use DateTimeImmutable;

final class ObligationStatusResolver
{
    public function resolve(DateTimeImmutable $nominalDueDate, bool $isPaid, ?CarbonImmutable $today = null): ObligationStatus
    {
        if ($isPaid) {
            return ObligationStatus::Paid;
        }

        $today = ($today ?? CarbonImmutable::now())->startOfDay();
        $due = CarbonImmutable::instance($nominalDueDate)->startOfDay();

        if ($today->greaterThan($due)) {
            return ObligationStatus::Overdue;
        }

        if ($today->diffInDays($due) <= 7) {
            return ObligationStatus::DueSoon;
        }

        return ObligationStatus::Open;
    }
}
