<?php

namespace App\Domain\Revenue;

use DateTimeImmutable;

final class RevenueLimit
{
    public const ANNUAL_LIMIT_CENTS = 8_100_000;

    public const MONTHLY_LIMIT_CENTS = 675_000;

    public const TOLERANCE_RATE = 0.20;

    public static function limitCents(DateTimeImmutable $openedAt, int $year): int
    {
        $openedYear = (int) $openedAt->format('Y');

        if ($year < $openedYear) {
            return 0;
        }

        if ($year > $openedYear) {
            return self::ANNUAL_LIMIT_CENTS;
        }

        $openedMonth = (int) $openedAt->format('n');
        $months = 12 - $openedMonth + 1;

        return self::MONTHLY_LIMIT_CENTS * $months;
    }

    public static function toleranceCents(int $limitCents): int
    {
        return (int) round($limitCents * (1 + self::TOLERANCE_RATE));
    }

    public static function band(int $accumulatedCents, int $limitCents): RevenueBand
    {
        if ($limitCents <= 0) {
            return RevenueBand::Ok;
        }

        if ($accumulatedCents > self::toleranceCents($limitCents)) {
            return RevenueBand::Desenquadramento;
        }

        if ($accumulatedCents > $limitCents) {
            return RevenueBand::ExcessoTolerado;
        }

        if ($accumulatedCents >= (int) round($limitCents * 0.80)) {
            return RevenueBand::Atencao;
        }

        return RevenueBand::Ok;
    }

    public static function percentage(int $accumulatedCents, int $limitCents): float
    {
        if ($limitCents <= 0) {
            return 0.0;
        }

        return ($accumulatedCents / $limitCents) * 100;
    }
}
