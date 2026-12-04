<?php

namespace Tests\Unit\Domain;

use App\Domain\Revenue\RevenueBand;
use App\Domain\Revenue\RevenueLimit;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class RevenueLimitTest extends TestCase
{
    public function test_limit_for_full_year_when_opened_in_january(): void
    {
        $openedAt = new DateTimeImmutable('2025-01-15');

        $this->assertSame(8_100_000, RevenueLimit::limitCents($openedAt, 2025));
    }

    public function test_limit_is_proportional_when_opened_in_december(): void
    {
        $openedAt = new DateTimeImmutable('2025-12-01');

        $this->assertSame(675_000, RevenueLimit::limitCents($openedAt, 2025));
    }

    public function test_limit_is_full_when_opened_in_previous_year(): void
    {
        $openedAt = new DateTimeImmutable('2024-06-10');

        $this->assertSame(8_100_000, RevenueLimit::limitCents($openedAt, 2025));
    }

    public function test_limit_is_zero_for_year_before_opening(): void
    {
        $openedAt = new DateTimeImmutable('2025-06-10');

        $this->assertSame(0, RevenueLimit::limitCents($openedAt, 2024));
    }

    public function test_proportional_limit_counts_opening_month(): void
    {
        $openedAt = new DateTimeImmutable('2025-10-20');

        // Outubro, novembro, dezembro = 3 meses
        $this->assertSame(2_025_000, RevenueLimit::limitCents($openedAt, 2025));
    }

    public function test_band_ok_below_80_percent(): void
    {
        $limit = 8_100_000;

        $this->assertSame(RevenueBand::Ok, RevenueLimit::band(6_479_999, $limit));
    }

    public function test_band_atencao_at_exactly_80_percent(): void
    {
        $limit = 8_100_000;

        $this->assertSame(RevenueBand::Atencao, RevenueLimit::band(6_480_000, $limit));
    }

    public function test_band_atencao_at_exactly_100_percent(): void
    {
        $limit = 8_100_000;

        $this->assertSame(RevenueBand::Atencao, RevenueLimit::band(8_100_000, $limit));
    }

    public function test_band_excesso_tolerado_one_cent_above_100_percent(): void
    {
        $limit = 8_100_000;

        $this->assertSame(RevenueBand::ExcessoTolerado, RevenueLimit::band(8_100_001, $limit));
    }

    public function test_band_excesso_tolerado_at_exactly_120_percent(): void
    {
        $limit = 8_100_000;

        $this->assertSame(RevenueBand::ExcessoTolerado, RevenueLimit::band(9_720_000, $limit));
    }

    public function test_band_desenquadramento_one_cent_above_120_percent(): void
    {
        $limit = 8_100_000;

        $this->assertSame(RevenueBand::Desenquadramento, RevenueLimit::band(9_720_001, $limit));
    }

    public function test_band_uses_proportional_limit(): void
    {
        $openedAt = new DateTimeImmutable('2025-12-01');
        $limit = RevenueLimit::limitCents($openedAt, 2025); // 675.000

        $this->assertSame(675_000, $limit);
        $this->assertSame(RevenueBand::Atencao, RevenueLimit::band(540_000, $limit)); // 80%
        $this->assertSame(RevenueBand::ExcessoTolerado, RevenueLimit::band(810_000, $limit)); // 120%
        $this->assertSame(RevenueBand::Desenquadramento, RevenueLimit::band(810_001, $limit));
    }

    public function test_tolerance_cents_is_120_percent(): void
    {
        $this->assertSame(9_720_000, RevenueLimit::toleranceCents(8_100_000));
        $this->assertSame(810_000, RevenueLimit::toleranceCents(675_000));
    }
}
