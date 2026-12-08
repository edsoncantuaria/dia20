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
            'Relatório mensal de receitas brutas — '.$monthName.' de '.$year,
            '',
        ];

        for ($m = 1; $m <= 12; $m++) {
            $mTotal = (int) $revenues->filter(fn ($r): bool => (int) $r->received_on->format('n') === $m)->sum('amount_cents');
            $lines[] = sprintf('%-12s %s', MeiReference::monthName($m).':', MeiReference::formatBrl($mTotal));
        }

        $lines[] = '';
        $lines[] = 'Total acumulado em '.$year.': '.MeiReference::formatBrl($yearTotal).' ('.$pct.'% do teto)';
        $lines[] = 'Teto MEI em '.$year.': '.MeiReference::formatBrl($limit);

        $binary = $pdf->render('Relatório mensal — '.$monthName.' '.$year, $lines);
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
            'Receita bruta por atividade e documento fiscal — '.$year,
            '',
            'Comércio/indústria com nota fiscal: '.MeiReference::formatBrl($comWith),
            'Comércio/indústria sem nota fiscal: '.MeiReference::formatBrl($comWithout),
            'Subtotal comércio/indústria: '.MeiReference::formatBrl($comWith + $comWithout),
            '',
            'Prestação de serviços com nota fiscal: '.MeiReference::formatBrl($srvWith),
            'Prestação de serviços sem nota fiscal: '.MeiReference::formatBrl($srvWithout),
            'Subtotal serviços: '.MeiReference::formatBrl($srvWith + $srvWithout),
            '',
            'Total geral em '.$year.': '.MeiReference::formatBrl($total),
            'Teto MEI em '.$year.': '.MeiReference::formatBrl($limit),
        ];

        $binary = $pdf->render('Receita por categoria — '.$year, $lines);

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
            'Resumo para a DASN-SIMEI — ano-calendário '.$calendarYear,
            '',
            'Receita bruta de comércio/indústria: '.MeiReference::formatBrl($comTotal),
            'Receita bruta de serviços: '.MeiReference::formatBrl($srvTotal),
            'Receita bruta total em '.$calendarYear.': '.MeiReference::formatBrl($total),
            'Teve empregado em '.$calendarYear.': '.($hasEmployee ? 'Sim' : 'Não'),
            '',
            'Prazo oficial de entrega: 31 de maio de '.$year.'.',
            'Quando 31 de maio cai no fim de semana, confirme no portal oficial ou com um contador.',
            'Confira todos os valores antes de transmitir no portal da Receita Federal.',
        ];

        $binary = $pdf->render('Resumo para a DASN — '.$calendarYear, $lines);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="resumo-dasn-'.$calendarYear.'.pdf"',
        ]);
    }
}
