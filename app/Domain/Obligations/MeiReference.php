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
        return __('Em :year a guia custa :commerce (comércio), :services (serviços) ou :both (comércio e serviços).', [
            'year' => self::DAS_REFERENCE_YEAR,
            'commerce' => self::formatBrl(self::dasAmountCents('comercio_industria')),
            'services' => self::formatBrl(self::dasAmountCents('servicos')),
            'both' => self::formatBrl(self::dasAmountCents('ambos')),
        ]);
    }

    public static function activityLabel(string $activity): string
    {
        return match ($activity) {
            'comercio_industria' => __('Comércio ou indústria'),
            'ambos' => __('Comércio e serviços'),
            default => __('Serviços'),
        };
    }

    public static function activityShortLabel(string $activity): string
    {
        return match ($activity) {
            'comercio_industria' => __('comércio'),
            'ambos' => __('misto'),
            default => __('serviços'),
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
            1 => __('Janeiro'),
            2 => __('Fevereiro'),
            3 => __('Março'),
            4 => __('Abril'),
            5 => __('Maio'),
            6 => __('Junho'),
            7 => __('Julho'),
            8 => __('Agosto'),
            9 => __('Setembro'),
            10 => __('Outubro'),
            11 => __('Novembro'),
            12 => __('Dezembro'),
            default => '',
        };
    }

    public static function monthShort(int $month): string
    {
        return match ($month) {
            1 => __('jan'),
            2 => __('fev'),
            3 => __('mar'),
            4 => __('abr'),
            5 => __('mai'),
            6 => __('jun'),
            7 => __('jul'),
            8 => __('ago'),
            9 => __('set'),
            10 => __('out'),
            11 => __('nov'),
            12 => __('dez'),
            default => '',
        };
    }

    public static function weekdayName(DateTimeInterface $date): string
    {
        return match ((int) $date->format('w')) {
            0 => __('domingo'),
            1 => __('segunda-feira'),
            2 => __('terça-feira'),
            3 => __('quarta-feira'),
            4 => __('quinta-feira'),
            5 => __('sexta-feira'),
            default => __('sábado'),
        };
    }

    public static function weekdayShort(DateTimeInterface $date): string
    {
        return match ((int) $date->format('w')) {
            0 => __('dom'),
            1 => __('seg'),
            2 => __('ter'),
            3 => __('qua'),
            4 => __('qui'),
            5 => __('sex'),
            default => __('sáb'),
        };
    }

    public static function nonBusinessReason(DateTimeInterface $date): string
    {
        $dow = (int) $date->format('w');

        return match ($dow) {
            6 => __('sábado'),
            0 => __('domingo'),
            default => __('feriado'),
        };
    }

    public static function formatShortDate(DateTimeInterface $date): string
    {
        return __(':weekday, :day :month', [
            'weekday' => self::weekdayShort($date),
            'day' => (int) $date->format('j'),
            'month' => self::monthShort((int) $date->format('n')),
        ]);
    }

    /** Nome do mês como aparece no meio de uma frase (minúsculo em pt e es). */
    public static function monthInline(int $month): string
    {
        $names = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

        return __($names[$month] ?? '');
    }

    public static function formatDayMonth(DateTimeInterface $date): string
    {
        return __(':day de :month', [
            'day' => (int) $date->format('j'),
            'month' => self::monthInline((int) $date->format('n')),
        ]);
    }

    public static function formatLongDate(DateTimeInterface $date): string
    {
        return __(':day de :month de :year', [
            'day' => (int) $date->format('j'),
            'month' => self::monthInline((int) $date->format('n')),
            'year' => $date->format('Y'),
        ]);
    }

    public static function competenceLabel(string $competence): string
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $competence, $m)) {
            return __(':month de :year', ['month' => self::monthInline((int) $m[2]), 'year' => $m[1]]);
        }

        return __('ano-calendário :year', ['year' => $competence]);
    }

    public static function dasnConfirmPopover(): string
    {
        return __('O prazo oficial da DASN é 31 de maio. Quando cai no fim de semana, confirme no portal oficial ou com um contador antes de contar com o próximo dia útil — há quem afirme que o prazo da DASN não é prorrogado.');
    }
}
