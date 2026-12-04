<?php

namespace App\Domain\Obligations;

use DateTimeImmutable;

final class Calendar
{
    /**
     * @return list<Obligation>
     */
    public static function forYear(int $year, DateTimeImmutable $openedAt): array
    {
        $obligations = [];
        $openedMonth = (int) $openedAt->format('Y-m-01');
        $openedYear = (int) $openedAt->format('Y');
        $openedMonthKey = $openedYear * 12 + (int) $openedAt->format('m');

        for ($month = 1; $month <= 12; $month++) {
            $nominal = new DateTimeImmutable(sprintf('%04d-%02d-20', $year, $month));
            $competence = $nominal->modify('first day of previous month');
            $competenceKey = ((int) $competence->format('Y')) * 12 + (int) $competence->format('m');

            if ($competenceKey < $openedMonthKey) {
                continue;
            }

            $obligations[] = self::makeObligation(
                ObligationKind::Das,
                $competence->format('Y-m'),
                $nominal,
            );
        }

        $dasnNominal = new DateTimeImmutable(sprintf('%04d-05-31', $year));
        $dasnCompetenceYear = $year - 1;
        if ($openedYear <= $dasnCompetenceYear) {
            $obligations[] = self::makeObligation(
                ObligationKind::Dasn,
                (string) $dasnCompetenceYear,
                $dasnNominal,
            );
        }

        usort($obligations, static function (Obligation $a, Obligation $b): int {
            $cmp = $a->nominalDueDate <=> $b->nominalDueDate;
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a->kind->value <=> $b->kind->value;
        });

        return $obligations;
    }

    private static function makeObligation(ObligationKind $kind, string $competence, DateTimeImmutable $nominal): Obligation
    {
        $fallsOnNonBusinessDay = Holidays::isNonBusinessDay($nominal);
        $nextBusinessDay = Holidays::nextBusinessDay($nominal);

        return new Obligation(
            kind: $kind,
            competence: $competence,
            nominalDueDate: $nominal,
            fallsOnNonBusinessDay: $fallsOnNonBusinessDay,
            nextBusinessDay: $nextBusinessDay,
        );
    }
}
