<?php

namespace Tests\Unit\Domain\Obligations;

use App\Domain\Obligations\Easter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EasterTest extends TestCase
{
    public static function easterSundays(): array
    {
        return [
            [2024, '2024-03-31'],
            [2025, '2025-04-20'],
            [2026, '2026-04-05'],
            [2027, '2027-03-28'],
            [2028, '2028-04-16'],
            [2029, '2029-04-01'],
            [2030, '2030-04-21'],
            [2031, '2031-04-13'],
            [2032, '2032-03-28'],
        ];
    }

    #[DataProvider('easterSundays')]
    public function test_it_calculates_easter_sunday(int $year, string $expected): void
    {
        $this->assertSame($expected, Easter::sunday($year)->format('Y-m-d'));
    }
}
