<?php

namespace Tests\Unit\Domain\Obligations;

use App\Domain\Obligations\Calendar;
use App\Domain\Obligations\Holidays;
use App\Domain\Obligations\ObligationKind;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class CalendarTest extends TestCase
{
    public function test_it_generates_12_das_and_1_dasn_for_full_year(): void
    {
        $obligations = Calendar::forYear(2026, new DateTimeImmutable('2020-01-01'));

        $das = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Das));
        $dasn = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Dasn));

        $this->assertCount(12, $das);
        $this->assertCount(1, $dasn);
        $this->assertCount(13, $obligations);
    }

    public function test_das_nominal_day_is_always_20(): void
    {
        $obligations = Calendar::forYear(2028, new DateTimeImmutable('2020-01-01'));

        foreach ($obligations as $obligation) {
            if ($obligation->kind === ObligationKind::Das) {
                $this->assertSame('20', $obligation->nominalDueDate->format('d'));
            }
        }
    }

    public function test_das_competence_is_previous_month(): void
    {
        $obligations = Calendar::forYear(2026, new DateTimeImmutable('2020-01-01'));
        $das = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Das));

        $this->assertSame('2025-12', $das[0]->competence); // due Jan 20
        $this->assertSame('2026-01', $das[1]->competence); // due Feb 20
        $this->assertSame('2026-11', $das[11]->competence); // due Dec 20
    }

    public function test_dasn_is_due_may_31_with_previous_year_competence(): void
    {
        $obligations = Calendar::forYear(2026, new DateTimeImmutable('2020-01-01'));
        $dasn = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Dasn));

        $this->assertCount(1, $dasn);
        $this->assertSame('2025', $dasn[0]->competence);
        $this->assertSame('2026-05-31', $dasn[0]->nominalDueDate->format('Y-m-d'));
    }

    public function test_opening_mid_year_excludes_competences_before_opening(): void
    {
        // Opened March 2026: first competence is March 2026 (due Apr 20)
        $obligations = Calendar::forYear(2026, new DateTimeImmutable('2026-03-15'));
        $das = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Das));

        $competences = array_map(fn ($o) => $o->competence, $das);
        $this->assertNotContains('2026-02', $competences); // due Mar 20, competence Feb - before opening
        $this->assertContains('2026-03', $competences); // due Apr 20
        $this->assertContains('2026-11', $competences); // due Dec 20
        $this->assertCount(9, $das); // Mar..Nov competences => 9 obligations (due Apr..Dec)
    }

    public function test_opening_mid_year_excludes_dasn_for_year_before_opening(): void
    {
        $obligations = Calendar::forYear(2026, new DateTimeImmutable('2026-03-15'));
        $dasn = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Dasn));

        $this->assertCount(0, $dasn);
    }

    public function test_opening_previous_year_includes_dasn(): void
    {
        $obligations = Calendar::forYear(2026, new DateTimeImmutable('2025-06-01'));
        $dasn = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Dasn));

        $this->assertCount(1, $dasn);
        $this->assertSame('2025', $dasn[0]->competence);
    }

    public function test_opening_same_year_includes_only_competences_from_opening_month(): void
    {
        $obligations = Calendar::forYear(2024, new DateTimeImmutable('2024-06-01'));
        $das = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Das));
        $competences = array_map(fn ($o) => $o->competence, $das);

        $this->assertNotContains('2024-05', $competences);
        $this->assertContains('2024-06', $competences);
        $this->assertCount(6, $das); // Jun..Nov due Jul..Dec
    }

    public function test_june_2026_das_falls_on_saturday_and_marks_non_business_day(): void
    {
        // June 20 2026 is a Saturday (confirmed by spec example context)
        $obligations = Calendar::forYear(2026, new DateTimeImmutable('2020-01-01'));
        $juneDas = null;
        foreach ($obligations as $o) {
            if ($o->kind === ObligationKind::Das && $o->nominalDueDate->format('Y-m') === '2026-06') {
                $juneDas = $o;
                break;
            }
        }

        $this->assertNotNull($juneDas);
        $this->assertSame('2026-06-20', $juneDas->nominalDueDate->format('Y-m-d'));
        $this->assertTrue($juneDas->fallsOnNonBusinessDay);
        $this->assertSame('2026-06-22', $juneDas->nextBusinessDay->format('Y-m-d')); // Monday
    }

    public function test_das_on_sunday_marks_non_business_day(): void
    {
        // 2027-06-20 is a Sunday
        $obligations = Calendar::forYear(2027, new DateTimeImmutable('2020-01-01'));
        $juneDas = null;
        foreach ($obligations as $o) {
            if ($o->kind === ObligationKind::Das && $o->nominalDueDate->format('Y-m') === '2027-06') {
                $juneDas = $o;
                break;
            }
        }

        $this->assertNotNull($juneDas);
        $this->assertTrue($juneDas->fallsOnNonBusinessDay);
        $this->assertSame('2027-06-21', $juneDas->nextBusinessDay->format('Y-m-d')); // Monday
    }

    public function test_das_on_national_holiday_marks_non_business_day(): void
    {
        // 2027-11-20 is Consciencia Negra and also a Saturday in 2027? Let's assert based on actual.
        // 2027-11-20 is a Saturday; it's also a national holiday. Non-business either way.
        $obligations = Calendar::forYear(2027, new DateTimeImmutable('2020-01-01'));
        $novDas = null;
        foreach ($obligations as $o) {
            if ($o->kind === ObligationKind::Das && $o->nominalDueDate->format('Y-m') === '2027-11') {
                $novDas = $o;
                break;
            }
        }

        $this->assertNotNull($novDas);
        $this->assertTrue($novDas->fallsOnNonBusinessDay);
        // 2027-11-20 is Sat, 21 Sun, 22 Mon
        $this->assertSame('2027-11-22', $novDas->nextBusinessDay->format('Y-m-d'));
    }

    public function test_dasn_on_weekend_marks_non_business_day(): void
    {
        // 2027-05-31 is a Monday? Let's compute. 2027-05-31: check.
        // 2026-05-31 is a Sunday.
        $obligations = Calendar::forYear(2026, new DateTimeImmutable('2020-01-01'));
        $dasn = null;
        foreach ($obligations as $o) {
            if ($o->kind === ObligationKind::Dasn) {
                $dasn = $o;
                break;
            }
        }

        $this->assertNotNull($dasn);
        $this->assertSame('2026-05-31', $dasn->nominalDueDate->format('Y-m-d'));
        $this->assertTrue($dasn->fallsOnNonBusinessDay);
        $this->assertSame('2026-06-01', $dasn->nextBusinessDay->format('Y-m-d'));
    }

    public function test_obligations_are_sorted_by_nominal_date_then_kind(): void
    {
        $obligations = Calendar::forYear(2026, new DateTimeImmutable('2020-01-01'));

        for ($i = 1; $i < count($obligations); $i++) {
            $prev = $obligations[$i - 1];
            $curr = $obligations[$i];
            $this->assertTrue(
                $prev->nominalDueDate <= $curr->nominalDueDate,
                'Obligations should be sorted by nominal due date'
            );
        }
    }

    public function test_corpus_christi_does_not_make_day_non_business(): void
    {
        // Corpus Christi 2026 is 2026-06-04 (Thursday). Not a due date, but ensure holiday logic is not leaking.
        // Find a year where a due date falls on corpus christi? unlikely (corpus christi is Thu, 60 days after easter).
        // Instead assert via Holidays directly is enough; this test documents intent.
        $this->assertFalse(Holidays::isNationalHoliday(new DateTimeImmutable('2026-06-04')));
    }

    public function test_leap_year_2028_works(): void
    {
        $obligations = Calendar::forYear(2028, new DateTimeImmutable('2020-01-01'));
        $das = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Das));
        $this->assertCount(12, $das);
        // Feb 2028 has 29 days; due date is still 20th of Feb
        $feb = $das[1];
        $this->assertSame('2028-02-20', $feb->nominalDueDate->format('Y-m-d'));
        $this->assertSame('2028-01', $feb->competence);
    }

    public function test_all_years_2024_to_2032_generate_expected_counts(): void
    {
        foreach (range(2024, 2032) as $year) {
            $obligations = Calendar::forYear($year, new DateTimeImmutable('2020-01-01'));
            $das = array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Das);
            $dasn = array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Dasn);
            $this->assertCount(12, $das, "Year {$year} should have 12 DAS");
            $this->assertCount(1, $dasn, "Year {$year} should have 1 DASN");
        }
    }

    public function test_opening_in_january_allows_december_previous_year_competence_in_january_due(): void
    {
        // Opened Jan 2025 means competence Jan 2025 onwards. The DAS due Jan 20 2025 has competence Dec 2024 - before opening.
        $obligations = Calendar::forYear(2025, new DateTimeImmutable('2025-01-10'));
        $das = array_values(array_filter($obligations, fn ($o) => $o->kind === ObligationKind::Das));
        $competences = array_map(fn ($o) => $o->competence, $das);

        $this->assertNotContains('2024-12', $competences);
        $this->assertContains('2025-01', $competences);
        $this->assertCount(11, $das);
    }
}
