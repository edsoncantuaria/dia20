<?php

namespace App\Domain\Obligations;

use DateTimeImmutable;

final class Holidays
{
    /**
     * @return array<string, string> date Y-m-d => name
     */
    public static function nationalHolidays(int $year): array
    {
        $easter = Easter::sunday($year);
        $goodFriday = $easter->modify('-2 days');

        $holidays = [
            sprintf('%04d-01-01', $year) => 'Confraternização Universal',
            sprintf('%04d-04-21', $year) => 'Tiradentes',
            sprintf('%04d-05-01', $year) => 'Dia do Trabalho',
            sprintf('%04d-09-07', $year) => 'Independência do Brasil',
            sprintf('%04d-10-12', $year) => 'Nossa Senhora Aparecida',
            sprintf('%04d-11-02', $year) => 'Finados',
            sprintf('%04d-11-15', $year) => 'Proclamação da República',
            sprintf('%04d-11-20', $year) => 'Dia Nacional de Zumbi e da Consciência Negra',
            sprintf('%04d-12-25', $year) => 'Natal',
            $goodFriday->format('Y-m-d') => 'Sexta-feira Santa',
        ];

        ksort($holidays);

        return $holidays;
    }

    /**
     * Corpus Christi is a federal optional point (ponto facultativo), not a national holiday.
     */
    public static function optionalPoints(int $year): array
    {
        $easter = Easter::sunday($year);
        $corpusChristi = $easter->modify('+60 days');

        return [
            $corpusChristi->format('Y-m-d') => 'Corpus Christi (ponto facultativo)',
        ];
    }

    public static function isNationalHoliday(DateTimeImmutable $date): bool
    {
        $year = (int) $date->format('Y');
        $key = $date->format('Y-m-d');

        return array_key_exists($key, self::nationalHolidays($year));
    }

    public static function isOptionalPoint(DateTimeImmutable $date): bool
    {
        $year = (int) $date->format('Y');
        $key = $date->format('Y-m-d');

        return array_key_exists($key, self::optionalPoints($year));
    }

    public static function isWeekend(DateTimeImmutable $date): bool
    {
        return in_array((int) $date->format('N'), [6, 7], true);
    }

    public static function isNonBusinessDay(DateTimeImmutable $date): bool
    {
        return self::isWeekend($date) || self::isNationalHoliday($date);
    }

    public static function nextBusinessDay(DateTimeImmutable $date): DateTimeImmutable
    {
        $candidate = $date;

        while (self::isNonBusinessDay($candidate)) {
            $candidate = $candidate->modify('+1 day');
        }

        return $candidate;
    }
}
