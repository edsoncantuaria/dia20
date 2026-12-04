<?php

namespace Tests\Unit\Domain\Obligations;

use App\Domain\Obligations\Holidays;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class HolidaysTest extends TestCase
{
    public function test_fixed_national_holidays_are_recognized(): void
    {
        $year = 2026;
        $expected = [
            '2026-01-01',
            '2026-04-21',
            '2026-05-01',
            '2026-09-07',
            '2026-10-12',
            '2026-11-02',
            '2026-11-15',
            '2026-11-20',
            '2026-12-25',
        ];

        foreach ($expected as $date) {
            $this->assertTrue(
                Holidays::isNationalHoliday(new DateTimeImmutable($date)),
                "Expected {$date} to be a national holiday"
            );
        }
    }

    public function test_good_friday_is_national_holiday(): void
    {
        $this->assertTrue(Holidays::isNationalHoliday(new DateTimeImmutable('2026-04-03')));
        $this->assertTrue(Holidays::isNationalHoliday(new DateTimeImmutable('2025-04-18')));
        $this->assertTrue(Holidays::isNationalHoliday(new DateTimeImmutable('2024-03-29')));
    }

    public function test_corpus_christi_is_optional_point_not_holiday(): void
    {
        $corpus = new DateTimeImmutable('2026-06-04');
        $this->assertTrue(Holidays::isOptionalPoint($corpus));
        $this->assertFalse(Holidays::isNationalHoliday($corpus));
        $this->assertFalse(Holidays::isNonBusinessDay($corpus));
    }

    public function test_carnival_is_not_treated_as_holiday(): void
    {
        // Carnival Monday 2026-02-16, Tuesday 2026-02-17
        $this->assertFalse(Holidays::isNationalHoliday(new DateTimeImmutable('2026-02-16')));
        $this->assertFalse(Holidays::isNationalHoliday(new DateTimeImmutable('2026-02-17')));
    }

    public function test_weekends_are_non_business_days(): void
    {
        $this->assertTrue(Holidays::isNonBusinessDay(new DateTimeImmutable('2026-06-20'))); // Saturday
        $this->assertTrue(Holidays::isNonBusinessDay(new DateTimeImmutable('2026-06-21'))); // Sunday
        $this->assertFalse(Holidays::isNonBusinessDay(new DateTimeImmutable('2026-06-22'))); // Monday
    }

    public function test_next_business_day_skips_weekend(): void
    {
        $saturday = new DateTimeImmutable('2026-06-20');
        $this->assertSame('2026-06-22', Holidays::nextBusinessDay($saturday)->format('Y-m-d'));
    }

    public function test_next_business_day_skips_holiday_and_weekend(): void
    {
        // 2027-11-20 is Saturday (Consciencia Negra) -> next business day Monday 22
        $date = new DateTimeImmutable('2027-11-20');
        $this->assertTrue(Holidays::isNonBusinessDay($date));
        $this->assertSame('2027-11-22', Holidays::nextBusinessDay($date)->format('Y-m-d'));
    }

    public function test_next_business_day_returns_same_day_when_business_day(): void
    {
        $monday = new DateTimeImmutable('2026-04-20');
        $this->assertSame('2026-04-20', Holidays::nextBusinessDay($monday)->format('Y-m-d'));
    }

    public function test_consciencia_negra_is_national_holiday_from_2024(): void
    {
        foreach (range(2024, 2032) as $year) {
            $this->assertTrue(
                Holidays::isNationalHoliday(new DateTimeImmutable(sprintf('%04d-11-20', $year))),
                "20/11/{$year} should be national holiday"
            );
        }
    }
}
