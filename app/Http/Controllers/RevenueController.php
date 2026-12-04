<?php

namespace App\Http\Controllers;

use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Domain\Revenue\RevenueLimit;
use App\Http\Requests\StoreRevenueRequest;
use App\Models\Business;
use App\Models\Revenue;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevenueController extends Controller
{
    public function index(Business $business, int $year): View
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $revenues = $business->revenues()
            ->whereYear('received_on', $year)
            ->orderByDesc('received_on')
            ->orderByDesc('id')
            ->get();

        $summary = $this->summarize($business, $year, $revenues);

        return view('revenues.index', [
            'business' => $business,
            'year' => $year,
            'revenues' => $revenues,
            'summary' => $summary,
        ]);
    }

    public function store(StoreRevenueRequest $request, Business $business): RedirectResponse
    {
        $this->authorize('update', $business);

        $data = $request->validated();

        $business->revenues()->create([
            'received_on' => $data['received_on'],
            'amount_cents' => $data['amount_cents'],
            'activity' => $data['activity'],
            'invoice' => $data['invoice'],
            'invoice_number' => $data['invoice_number'] ?? null,
            'customer_document' => $data['customer_document'] ?? null,
            'note' => $data['note'] ?? null,
        ]);

        $year = (int) CarbonImmutable::parse($data['received_on'])->format('Y');

        return redirect()
            ->route('revenues.index', ['business' => $business, 'year' => $year])
            ->with('status', 'Receita registrada.');
    }

    public function destroy(Business $business, Revenue $revenue): RedirectResponse
    {
        $this->authorize('update', $business);
        abort_unless($revenue->business_id === $business->id, 404);

        $year = (int) $revenue->received_on->format('Y');
        $revenue->delete();

        return redirect()
            ->route('revenues.index', ['business' => $business, 'year' => $year])
            ->with('status', 'Receita removida.');
    }

    public function csv(Business $business, int $year): StreamedResponse
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $revenues = $business->revenues()
            ->whereYear('received_on', $year)
            ->orderBy('received_on')
            ->orderBy('id')
            ->get();

        $summary = $this->summarize($business, $year, $revenues);
        $filename = 'faturamento-'.$year.'.csv';

        return response()->streamDownload(function () use ($summary, $year): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Relatório mensal de receitas brutas - '.$year], ';');
            fputcsv($out, ['Mês', 'Comércio/indústria com nota (R$)', 'Comércio/indústria sem nota (R$)', 'Serviços com nota (R$)', 'Serviços sem nota (R$)', 'Total do mês (R$)'], ';');

            foreach ($summary['months'] as $month) {
                fputcsv($out, [
                    $month['label'],
                    $this->formatBrl($month['commerce_with']),
                    $this->formatBrl($month['commerce_without']),
                    $this->formatBrl($month['services_with']),
                    $this->formatBrl($month['services_without']),
                    $this->formatBrl($month['total']),
                ], ';');
            }

            fputcsv($out, [
                'Total do ano',
                $this->formatBrl($summary['commerce_with']),
                $this->formatBrl($summary['commerce_without']),
                $this->formatBrl($summary['services_with']),
                $this->formatBrl($summary['services_without']),
                $this->formatBrl($summary['total']),
            ], ';');

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  Collection<int, Revenue>  $revenues
     * @return array<string, mixed>
     */
    private function summarize(Business $business, int $year, $revenues): array
    {
        $openedAt = CarbonImmutable::parse($business->opened_at->toDateString(), 'America/Sao_Paulo');
        $limit = RevenueLimit::limitCents($openedAt->toDateTimeImmutable(), $year);
        $total = (int) $revenues->sum('amount_cents');
        $band = RevenueLimit::band($total, $limit);
        $percentage = RevenueLimit::percentage($total, $limit);
        $tolerance = RevenueLimit::toleranceCents($limit);
        $remaining = max(0, $limit - $total);
        $remainingTolerance = max(0, $tolerance - $total);

        $monthNames = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $items = $revenues->filter(fn (Revenue $r): bool => (int) $r->received_on->format('n') === $m);
            if ($items->isEmpty()) {
                continue;
            }

            $commerceWith = (int) $items->where('activity', RevenueActivity::ComercioIndustria)->where('invoice', RevenueInvoice::ComNota)->sum('amount_cents');
            $commerceWithout = (int) $items->where('activity', RevenueActivity::ComercioIndustria)->where('invoice', RevenueInvoice::SemNota)->sum('amount_cents');
            $servicesWith = (int) $items->where('activity', RevenueActivity::Servicos)->where('invoice', RevenueInvoice::ComNota)->sum('amount_cents');
            $servicesWithout = (int) $items->where('activity', RevenueActivity::Servicos)->where('invoice', RevenueInvoice::SemNota)->sum('amount_cents');
            $monthTotal = $commerceWith + $commerceWithout + $servicesWith + $servicesWithout;

            $months[] = [
                'month' => $m,
                'label' => $monthNames[$m],
                'commerce_with' => $commerceWith,
                'commerce_without' => $commerceWithout,
                'services_with' => $servicesWith,
                'services_without' => $servicesWithout,
                'total' => $monthTotal,
            ];
        }

        $commerceWith = (int) $revenues->where('activity', RevenueActivity::ComercioIndustria)->where('invoice', RevenueInvoice::ComNota)->sum('amount_cents');
        $commerceWithout = (int) $revenues->where('activity', RevenueActivity::ComercioIndustria)->where('invoice', RevenueInvoice::SemNota)->sum('amount_cents');
        $servicesWith = (int) $revenues->where('activity', RevenueActivity::Servicos)->where('invoice', RevenueInvoice::ComNota)->sum('amount_cents');
        $servicesWithout = (int) $revenues->where('activity', RevenueActivity::Servicos)->where('invoice', RevenueInvoice::SemNota)->sum('amount_cents');
        $commerceTotal = $commerceWith + $commerceWithout;
        $servicesTotal = $servicesWith + $servicesWithout;

        return [
            'limit' => $limit,
            'tolerance' => $tolerance,
            'total' => $total,
            'remaining' => $remaining,
            'remaining_tolerance' => $remainingTolerance,
            'band' => $band,
            'percentage' => $percentage,
            'percentage_capped' => min(100.0, $percentage),
            'is_proportional' => (int) $openedAt->format('Y') === $year,
            'months' => $months,
            'commerce_with' => $commerceWith,
            'commerce_without' => $commerceWithout,
            'services_with' => $servicesWith,
            'services_without' => $servicesWithout,
            'commerce_total' => $commerceTotal,
            'services_total' => $servicesTotal,
            'has_revenues' => $revenues->isNotEmpty(),
        ];
    }

    private function formatBrl(int $cents): string
    {
        $value = $cents / 100;

        return number_format($value, 2, ',', '.');
    }
}
