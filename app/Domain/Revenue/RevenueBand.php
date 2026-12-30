<?php

namespace App\Domain\Revenue;

enum RevenueBand: string
{
    case Ok = 'ok';
    case Atencao = 'atencao';
    case ExcessoTolerado = 'excesso_tolerado';
    case Desenquadramento = 'desenquadramento';

    public function label(): string
    {
        return match ($this) {
            self::Ok => __('Dentro do limite'),
            self::Atencao => __('Atenção ao limite'),
            self::ExcessoTolerado => __('Excesso dentro da tolerância'),
            self::Desenquadramento => __('Acima da tolerância de 20%'),
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::Ok => __('O faturamento acumulado está dentro do limite anual do MEI.'),
            self::Atencao => __('O faturamento acumulado passou de 80% do limite anual. Acompanhe com atenção.'),
            self::ExcessoTolerado => __('O faturamento passou do limite anual, mas ainda dentro da tolerância de 20%. Pode haver DAS sobre o excedente e desenquadramento no ano seguinte. Confira no Portal do Simples Nacional e com seu contador.'),
            self::Desenquadramento => __('O faturamento passou de 120% do limite anual. O desenquadramento pode ser imediato e pode retroagir a 1º de janeiro. Confira no Portal do Simples Nacional e com seu contador.'),
        };
    }
}
