<?php

namespace App\Domain\Revenue;

enum RevenueInvoice: string
{
    case ComNota = 'com_nota';
    case SemNota = 'sem_nota';

    public function label(): string
    {
        return match ($this) {
            self::ComNota => __('Com nota'),
            self::SemNota => __('Sem nota'),
        };
    }
}
