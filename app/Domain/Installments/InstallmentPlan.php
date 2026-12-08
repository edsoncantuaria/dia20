<?php

namespace App\Domain\Installments;

use InvalidArgumentException;

final readonly class InstallmentPlan
{
    public const MAX_INSTALLMENTS = 60;

    public const MIN_INSTALLMENT_CENTS = 5000;

    public function __construct(
        public int $totalCents,
        public int $maxInstallments,
    ) {}

    public static function fromTotalCents(int $totalCents): self
    {
        $normalized = max(0, $totalCents);
        $max = min(self::MAX_INSTALLMENTS, intdiv($normalized, self::MIN_INSTALLMENT_CENTS));

        return new self(
            totalCents: $normalized,
            maxInstallments: $max,
        );
    }

    public function maxInstallments(): int
    {
        return $this->maxInstallments;
    }

    public function canInstall(): bool
    {
        return $this->maxInstallments >= 1;
    }

    public function installmentFor(int $installments): int
    {
        if ($installments < 1 || $installments > $this->maxInstallments) {
            throw new InvalidArgumentException(sprintf(
                'Número de parcelas inválido: %d (permitido de 1 a %d).',
                $installments,
                $this->maxInstallments,
            ));
        }

        return (int) round($this->totalCents / $installments);
    }

    /**
     * @return array<int, int>
     */
    public function options(): array
    {
        $options = [];

        for ($n = 1; $n <= $this->maxInstallments; $n++) {
            $options[$n] = $this->installmentFor($n);
        }

        return $options;
    }
}
