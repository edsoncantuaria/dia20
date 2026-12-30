<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\MeiReference;
use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Domain\Revenue\RevenueLimit;
use App\Models\Business;
use App\Services\SimplePdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Business $business): View
    {
        $this->authorize('view', $business);

        $now = CarbonImmutable::now('America/Sao_Paulo');
        $year = $now->year;
        $month = $now->month;
        $calendarYear = $year - 1;

        $monthRevenue = (int) $business->revenues()
            ->whereYear('received_on', $year)
            ->whereMonth('received_on', $month)
            ->sum('amount_cents');

        $yearRevenue = (int) $business->revenues()
            ->whereYear('received_on', $year)
            ->sum('amount_cents');

        $dasnRevenue = (int) $business->revenues()
            ->whereYear('received_on', $calendarYear)
            ->sum('amount_cents');

        return view('reports.index', [
            'business' => $business,
            'now' => $now,
            'year' => $year,
            'month' => $month,
            'monthName' => MeiReference::monthName($month),
            'calendarYear' => $calendarYear,
            'monthRevenue' => $monthRevenue,
            'yearRevenue' => $yearRevenue,
            'dasnRevenue' => $dasnRevenue,
        ]);
    }

    public function monthlyPdf(Business $business, int $year, int $month, SimplePdf $pdf): Response
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100 && $month >= 1 && $month <= 12, 404);

        $revenues = $business->revenues()
            ->whereYear('received_on', $year)
            ->get();

        $openedAt = CarbonImmutable::parse($business->opened_at->toDateString(), 'America/Sao_Paulo');
        $limit = RevenueLimit::limitCents($openedAt->toDateTimeImmutable(), $year);
        $yearTotal = (int) $revenues->sum('amount_cents');
        $pct = (int) round(RevenueLimit::percentage($yearTotal, $limit));

        $monthName = MeiReference::monthName($month);
        $lines = [
            '#'.$business->name.' — CNPJ '.$business->maskedCnpj(),
            __('Relatório mensal de receitas brutas — :month de :year', ['month' => $monthName, 'year' => $year]),
            '',
        ];

        for ($m = 1; $m <= 12; $m++) {
            $mTotal = (int) $revenues->filter(fn ($r): bool => (int) $r->received_on->format('n') === $m)->sum('amount_cents');
            $lines[] = sprintf('%-12s %s', MeiReference::monthName($m).':', MeiReference::formatBrl($mTotal));
        }

        $lines[] = '';
        $lines[] = __('Total acumulado em :year: :value (:pct% do teto)', ['year' => $year, 'value' => MeiReference::formatBrl($yearTotal), 'pct' => $pct]);
        $lines[] = __('Teto MEI em :year: :value', ['year' => $year, 'value' => MeiReference::formatBrl($limit)]);

        $binary = $pdf->render(__('Relatório mensal').' — '.$monthName.' '.$year, $lines);
        $filename = sprintf('relatorio-mensal-%04d-%02d.pdf', $year, $month);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function categoryPdf(Business $business, int $year, SimplePdf $pdf): Response
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $revenues = $business->revenues()
            ->whereYear('received_on', $year)
            ->get();

        $comWith = (int) $revenues->where('activity', RevenueActivity::ComercioIndustria)->where('invoice', RevenueInvoice::ComNota)->sum('amount_cents');
        $comWithout = (int) $revenues->where('activity', RevenueActivity::ComercioIndustria)->where('invoice', RevenueInvoice::SemNota)->sum('amount_cents');
        $srvWith = (int) $revenues->where('activity', RevenueActivity::Servicos)->where('invoice', RevenueInvoice::ComNota)->sum('amount_cents');
        $srvWithout = (int) $revenues->where('activity', RevenueActivity::Servicos)->where('invoice', RevenueInvoice::SemNota)->sum('amount_cents');
        $total = $comWith + $comWithout + $srvWith + $srvWithout;

        $openedAt = CarbonImmutable::parse($business->opened_at->toDateString(), 'America/Sao_Paulo');
        $limit = RevenueLimit::limitCents($openedAt->toDateTimeImmutable(), $year);

        $lines = [
            '#'.$business->name.' — CNPJ '.$business->maskedCnpj(),
            __('Receita bruta por atividade e documento fiscal').' — '.$year,
            '',
            __('Comércio/indústria com nota fiscal').': '.MeiReference::formatBrl($comWith),
            __('Comércio/indústria sem nota fiscal').': '.MeiReference::formatBrl($comWithout),
            __('Subtotal comércio/indústria').': '.MeiReference::formatBrl($comWith + $comWithout),
            '',
            __('Prestação de serviços com nota fiscal').': '.MeiReference::formatBrl($srvWith),
            __('Prestação de serviços sem nota fiscal').': '.MeiReference::formatBrl($srvWithout),
            __('Subtotal serviços').': '.MeiReference::formatBrl($srvWith + $srvWithout),
            '',
            __('Total geral em :year', ['year' => $year]).': '.MeiReference::formatBrl($total),
            __('Teto MEI em :year: :value', ['year' => $year, 'value' => MeiReference::formatBrl($limit)]),
        ];

        $binary = $pdf->render(__('Receita por categoria').' — '.$year, $lines);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="receita-por-categoria-'.$year.'.pdf"',
        ]);
    }

    public function dasnPdf(Business $business, int $year, SimplePdf $pdf): Response
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $calendarYear = $year - 1;
        $revenues = $business->revenues()
            ->whereYear('received_on', $calendarYear)
            ->get();

        $comTotal = (int) $revenues->where('activity', RevenueActivity::ComercioIndustria)->sum('amount_cents');
        $srvTotal = (int) $revenues->where('activity', RevenueActivity::Servicos)->sum('amount_cents');
        $total = $comTotal + $srvTotal;
        $pref = $business->reminderPreference;
        $hasEmployee = $pref !== null && $pref->has_employee;

        $lines = [
            '#'.$business->name.' — CNPJ '.$business->maskedCnpj(),
            __('Resumo para a DASN-SIMEI — ano-calendário :year', ['year' => $calendarYear]),
            '',
            __('Receita bruta de comércio/indústria').': '.MeiReference::formatBrl($comTotal),
            __('Receita bruta de serviços').': '.MeiReference::formatBrl($srvTotal),
            __('Receita bruta total em :year', ['year' => $calendarYear]).': '.MeiReference::formatBrl($total),
            __('Teve empregado em :year', ['year' => $calendarYear]).': '.($hasEmployee ? __('Sim') : __('Não')),
            '',
            __('Prazo oficial de entrega: 31 de maio de :year.', ['year' => $year]),
            __('Quando 31 de maio cai no fim de semana, confirme no portal oficial ou com um contador.'),
            __('Confira todos os valores antes de transmitir no portal da Receita Federal.'),
        ];

        $binary = $pdf->render(__('Resumo para a DASN').' — '.$calendarYear, $lines);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="resumo-dasn-'.$calendarYear.'.pdf"',
        ]);
    }
}
