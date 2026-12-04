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
            self::Open => 'Em aberto',
            self::DueSoon => 'Vence em 7 dias',
            self::Overdue => 'Atrasado',
            self::Paid => 'Pago',
        };
    }
}
