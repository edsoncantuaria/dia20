<?php

namespace App\Domain\Obligations;

enum ObligationKind: string
{
    case Das = 'das';
    case Dasn = 'dasn';

    public function label(): string
    {
        return match ($this) {
            self::Das => 'DAS-MEI',
            self::Dasn => 'DASN-SIMEI',
        };
    }
}
