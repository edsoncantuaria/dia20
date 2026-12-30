<?php

namespace App\Domain\Obligations;

enum ObligationStatus: string
{
    case Open = 'open';
    case DueSoon = 'due_soon';
    case Overdue = 'overdue';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Em aberto'),
            self::DueSoon => __('Vence em 7 dias'),
            self::Overdue => __('Atrasado'),
            self::Paid => __('Pago'),
        };
    }
}
