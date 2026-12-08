<?php

namespace Tests\Unit\Domain\Installments;

use App\Domain\Installments\InstallmentPlan;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class InstallmentPlanTest extends TestCase
{
    public function test_constants_match_official_rules(): void
    {
        $this->assertSame(60, InstallmentPlan::MAX_INSTALLMENTS);
        $this->assertSame(5000, InstallmentPlan::MIN_INSTALLMENT_CENTS);
    }

    public function test_computes_max_installments_from_total_cents(): void
    {
        $this->assertSame(0, InstallmentPlan::fromTotalCents(0)->maxInstallments());
        $this->assertSame(0, InstallmentPlan::fromTotalCents(4999)->maxInstallments());
        $this->assertSame(1, InstallmentPlan::fromTotalCents(5000)->maxInstallments());
        $this->assertSame(1, InstallmentPlan::fromTotalCents(8205)->maxInstallments());
        $this->assertSame(9, InstallmentPlan::fromTotalCents(49230)->maxInstallments());
        $this->assertSame(60, InstallmentPlan::fromTotalCents(300000)->maxInstallments());
        $this->assertSame(60, InstallmentPlan::fromTotalCents(999999)->maxInstallments());
    }

    public function test_can_install_is_false_below_minimum(): void
    {
        $this->assertFalse(InstallmentPlan::fromTotalCents(4999)->canInstall());
        $this->assertSame([], InstallmentPlan::fromTotalCents(4999)->options());
        $this->assertTrue(InstallmentPlan::fromTotalCents(5000)->canInstall());
    }

    public function test_computes_installment_value_with_rounding(): void
    {
        $plan = InstallmentPlan::fromTotalCents(49230);

        $this->assertSame(49230, $plan->installmentFor(1));
        $this->assertSame(8205, $plan->installmentFor(6));
        $this->assertSame(5470, $plan->installmentFor(9));

        $options = $plan->options();
        $this->assertCount(9, $options);
        $this->assertSame(5470, $options[9]);
    }

    public function test_negative_total_is_normalized_to_zero(): void
    {
        $plan = InstallmentPlan::fromTotalCents(-1000);

        $this->assertSame(0, $plan->totalCents);
        $this->assertSame(0, $plan->maxInstallments);
        $this->assertFalse($plan->canInstall());
    }

    public function test_installment_for_rejects_out_of_range_count(): void
    {
        $plan = InstallmentPlan::fromTotalCents(49230);

        $this->expectException(InvalidArgumentException::class);
        $plan->installmentFor(10);
    }
}
