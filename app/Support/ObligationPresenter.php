<?php

namespace App\Support;

use App\Domain\Obligations\Obligation;
use App\Domain\Obligations\ObligationStatus;
use App\Domain\Obligations\ObligationStatusResolver;
use App\Models\Payment;
use Carbon\CarbonImmutable;

final readonly class ObligationPresenter
{
    public function __construct(
        public Obligation $obligation,
        public ObligationStatus $status,
        public ?Payment $payment,
    ) {}

    public static function from(Obligation $obligation, ?Payment $payment, ?CarbonImmutable $today = null): self
    {
        $resolver = new ObligationStatusResolver;

        return new self(
            obligation: $obligation,
            status: $resolver->resolve($obligation->nominalDueDate, $payment !== null, $today),
            payment: $payment,
        );
    }
}
