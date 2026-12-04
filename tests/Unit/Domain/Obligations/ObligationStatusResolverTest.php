<?php

namespace Tests\Unit\Domain\Obligations;

use App\Domain\Obligations\ObligationStatus;
use App\Domain\Obligations\ObligationStatusResolver;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ObligationStatusResolverTest extends TestCase
{
    private ObligationStatusResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new ObligationStatusResolver;
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_paid_wins_over_any_date(): void
    {
        CarbonImmutable::setTestNow('2026-06-30');
        $status = $this->resolver->resolve(new DateTimeImmutable('2026-06-20'), true);

        $this->assertSame(ObligationStatus::Paid, $status);
    }

    public function test_overdue_when_past_nominal_date(): void
    {
        CarbonImmutable::setTestNow('2026-06-21');
        $status = $this->resolver->resolve(new DateTimeImmutable('2026-06-20'), false);

        $this->assertSame(ObligationStatus::Overdue, $status);
    }

    public function test_due_soon_on_the_due_day(): void
    {
        CarbonImmutable::setTestNow('2026-06-20');
        $status = $this->resolver->resolve(new DateTimeImmutable('2026-06-20'), false);

        $this->assertSame(ObligationStatus::DueSoon, $status);
    }

    public function test_due_soon_when_7_days_before(): void
    {
        CarbonImmutable::setTestNow('2026-06-13');
        $status = $this->resolver->resolve(new DateTimeImmutable('2026-06-20'), false);

        $this->assertSame(ObligationStatus::DueSoon, $status);
    }

    public function test_due_soon_when_1_day_before(): void
    {
        CarbonImmutable::setTestNow('2026-06-19');
        $status = $this->resolver->resolve(new DateTimeImmutable('2026-06-20'), false);

        $this->assertSame(ObligationStatus::DueSoon, $status);
    }

    public function test_open_when_more_than_7_days_before(): void
    {
        CarbonImmutable::setTestNow('2026-06-12');
        $status = $this->resolver->resolve(new DateTimeImmutable('2026-06-20'), false);

        $this->assertSame(ObligationStatus::Open, $status);
    }

    public function test_open_far_in_future(): void
    {
        CarbonImmutable::setTestNow('2026-01-01');
        $status = $this->resolver->resolve(new DateTimeImmutable('2026-12-20'), false);

        $this->assertSame(ObligationStatus::Open, $status);
    }
}
