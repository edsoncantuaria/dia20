<?php

namespace App\Domain\Revenue;

enum RevenueActivity: string
{
    case ComercioIndustria = 'comercio_industria';
    case Servicos = 'servicos';

    public function label(): string
    {
        return match ($this) {
            self::ComercioIndustria => __('Comércio / indústria'),
            self::Servicos => __('Serviços'),
        };
    }
}
