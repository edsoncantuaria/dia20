<?php

namespace App\Domain\Obligations;

use DateTimeInterface;

final class MeiReference
{
    public const PGMEI_URL = 'https://www8.receita.fazenda.gov.br/SimplesNacional/Aplicacoes/ATSPO/pgmei.app/Identificacao';

    public const DASN_URL = 'https://www8.receita.fazenda.gov.br/SimplesNacional/Aplicacoes/ATSPO/dasnsimei.app/Identificacao';

    public const NFSE_URL = 'https://www.nfse.gov.br/EmissorNacional';

    public const RECEITA_IRPF_URL = 'https://www.gov.br/receitafederal';

    public const CCMEI_URL = 'https://www.gov.br/empresas-e-negocios/pt-br/empreendedor/servicos-para-mei/emissao-de-comprovante-ccmei';

    public const CNPJ_CARD_URL = 'https://solucoes.receita.fazenda.gov.br/Servicos/cnpjreva/Cnpjreva_Solicitacao.asp';

    public const PARCELAMENTO_GOV_URL = 'https://www.gov.br/pt-br/servicos/parcelar-imposto-mei';

    public const REGULARIZE_URL = 'https://www.regularize.pgfn.gov.br';

    public const LIMIT_2027_CENTS = 11_000_000;

    public const IRPF_TAXABLE_LIMIT_CENTS = 3_558_400;

    public const IRPF_EXEMPT_LIMIT_CENTS = 20_000_000;

    /**
     * Valores oficiais do DAS-MEI do ano de referência (salário mínimo vigente).
     * Fonte única: nenhum template crava valores da guia.
     */
    /** Ano de referência dos valores oficiais do DAS-MEI abaixo. */
    public const DAS_REFERENCE_YEAR = 2026;

    /** Salário mínimo do ano de referência, em centavos. */
    public const DAS_MINIMUM_WAGE_CENTS = 162100;

    public static function dasAmountCents(string $activity): int
    {
        return match ($activity) {
            'comercio_industria' => 8205,
            'ambos' => 8705,
            default => 8605,
        };
    }

    /** Frase com os três valores da guia, a partir da fonte única. */
    public static function dasGuideSummary(): string
    {
        return sprintf(
            'Em %d a guia custa %s (comércio), %s (serviços) ou %s (comércio e serviços).',
            self::DAS_REFERENCE_YEAR,
            self::formatBrl(self::dasAmountCents('comercio_industria')),
            self::formatBrl(self::dasAmountCents('servicos')),
            self::formatBrl(self::dasAmountCents('ambos')),
        );
    }

    public static function activityLabel(string $activity): string
    {
        return match ($activity) {
            'comercio_industria' => 'Comércio ou indústria',
            'ambos' => 'Comércio e serviços',
            default => 'Serviços',
        };
    }

    public static function activityShortLabel(string $activity): string
    {
        return match ($activity) {
            'comercio_industria' => 'comércio',
            'ambos' => 'misto',
            default => 'serviços',
        };
    }

    public static function formatBrl(int $cents): string
    {
        $neg = $cents < 0;
        $abs = abs($cents) / 100;

        return ($neg ? '-R$ ' : 'R$ ').number_format($abs, 2, ',', '.');
    }

    public static function monthName(int $month): string
    {
        return match ($month) {
            1 => 'Janeiro',
            2 => 'Fevereiro',
            3 => 'Março',
            4 => 'Abril',
            5 => 'Maio',
            6 => 'Junho',
            7 => 'Julho',
            8 => 'Agosto',
            9 => 'Setembro',
            10 => 'Outubro',
            11 => 'Novembro',
            12 => 'Dezembro',
            default => '',
        };
    }

    public static function monthShort(int $month): string
    {
        return match ($month) {
            1 => 'jan',
            2 => 'fev',
            3 => 'mar',
            4 => 'abr',
            5 => 'mai',
            6 => 'jun',
            7 => 'jul',
            8 => 'ago',
            9 => 'set',
            10 => 'out',
            11 => 'nov',
            12 => 'dez',
            default => '',
        };
    }

    public static function weekdayName(DateTimeInterface $date): string
    {
        return match ((int) $date->format('w')) {
            0 => 'domingo',
            1 => 'segunda-feira',
            2 => 'terça-feira',
            3 => 'quarta-feira',
            4 => 'quinta-feira',
            5 => 'sexta-feira',
            default => 'sábado',
        };
    }

    public static function weekdayShort(DateTimeInterface $date): string
    {
        return match ((int) $date->format('w')) {
            0 => 'dom',
            1 => 'seg',
            2 => 'ter',
            3 => 'qua',
            4 => 'qui',
            5 => 'sex',
            default => 'sáb',
        };
    }

    public static function nonBusinessReason(DateTimeInterface $date): string
    {
        $dow = (int) $date->format('w');

        return match ($dow) {
            6 => 'sábado',
            0 => 'domingo',
            default => 'feriado',
        };
    }

    public static function formatShortDate(DateTimeInterface $date): string
    {
        return sprintf(
            '%s, %d %s',
            self::weekdayShort($date),
            (int) $date->format('j'),
            self::monthShort((int) $date->format('n')),
        );
    }

    public static function competenceLabel(string $competence): string
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $competence, $m)) {
            return strtolower(self::monthName((int) $m[2])).' de '.$m[1];
        }

        return 'ano-calendário '.$competence;
    }

    public static function dasnConfirmPopover(): string
    {
        return 'O prazo oficial da DASN é 31 de maio. Quando cai no fim de semana, confirme no portal oficial ou com um contador antes de contar com o próximo dia útil — há quem afirme que o prazo da DASN não é prorrogado.';
    }
}
