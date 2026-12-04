<?php

namespace Tests\Unit\Domain\Obligations;

use App\Domain\Obligations\Calendar;
use App\Domain\Obligations\ObligationKind;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CalendarEdgeCasesTest extends TestCase
{
    public function test_dasn_on_saturday_2025(): void
    {
        $obligations = Calendar::forYear(2025, new DateTimeImmutable('2020-01-01'));
        $dasn = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Dasn))[0];

        $this->assertSame('2025-05-31', $dasn->nominalDueDate->format('Y-m-d'));
        $this->assertTrue($dasn->fallsOnNonBusinessDay);
        $this->assertSame('2025-06-02', $dasn->nextBusinessDay->format('Y-m-d')); // Sat -> Mon (Jun 1 is Sun? 2025-06-01 is Sunday)
    }

    public function test_april_20_2025_is_easter_sunday(): void
    {
        $obligations = Calendar::forYear(2025, new DateTimeImmutable('2020-01-01'));
        $apr = null;
        foreach ($obligations as $o) {
            if ($o->kind === ObligationKind::Das && $o->nominalDueDate->format('Y-m-d') === '2025-04-20') {
                $apr = $o;
            }
        }
        $this->assertNotNull($apr);
        $this->assertTrue($apr->fallsOnNonBusinessDay);
        $this->assertSame('2025-04-22', $apr->nextBusinessDay->format('Y-m-d')); // Sun 20, Mon 21 is Tiradentes holiday! Tue 22
    }

    public function test_november_20_holiday_consciencia_negra(): void
    {
        // 2025-11-20 is a Thursday and is Consciencia Negra
        $obligations = Calendar::forYear(2025, new DateTimeImmutable('2020-01-01'));
        $nov = null;
        foreach ($obligations as $o) {
            if ($o->kind === ObligationKind::Das && $o->nominalDueDate->format('Y-m') === '2025-11') {
                $nov = $o;
            }
        }
        $this->assertNotNull($nov);
        $this->assertSame('2025-11-20', $nov->nominalDueDate->format('Y-m-d'));
        $this->assertTrue($nov->fallsOnNonBusinessDay);
        $this->assertSame('2025-11-21', $nov->nextBusinessDay->format('Y-m-d'));
    }

    public static function businessDayCases(): array
    {
        return [
            // year, month, expected fallsOnNonBusinessDay, expected nextBusinessDay
            [2024, '2024-04', true, '2024-04-22'],  // 20/04/2024 is Saturday, 21 is Tiradentes(Sunday) -> 22 Mon
            [2024, '2024-07', true, '2024-07-22'],  // 20/07/2024 is Saturday
            [2024, '2024-10', true, '2024-10-21'],  // 20/10/2024 is Sunday
            [2026, '2026-01', false, '2026-01-20'], // Tuesday
            [2026, '2026-02', false, '2026-02-20'], // Friday
        ];
    }

    #[DataProvider('businessDayCases')]
    public function test_known_das_cases(int $year, string $month, bool $expectedNonBusiness, string $expectedNext): void
    {
        $obligations = Calendar::forYear($year, new DateTimeImmutable('2020-01-01'));
        $das = null;
        foreach ($obligations as $o) {
            if ($o->kind === ObligationKind::Das && $o->nominalDueDate->format('Y-m') === $month) {
                $das = $o;
                break;
            }
        }
        $this->assertNotNull($das, "DAS for {$month} not found");
        $this->assertSame($expectedNonBusiness, $das->fallsOnNonBusinessDay, "non-business flag for {$month}");
        $this->assertSame($expectedNext, $das->nextBusinessDay->format('Y-m-d'), "next business day for {$month}");
    }
}
