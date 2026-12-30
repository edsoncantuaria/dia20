<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\MeiReference;
use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Domain\Revenue\RevenueLimit;
use App\Http\Requests\StoreRevenueRequest;
use App\Models\Business;
use App\Models\Revenue;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $now = CarbonImmutable::now('America/Sao_Paulo');
        $monthlyGrid = [];
        for ($m = 1; $m <= 12; $m++) {
            $cents = (int) $revenues->filter(fn (Revenue $r): bool => (int) $r->received_on->format('n') === $m)->sum('amount_cents');
            $monthlyGrid[] = [
                'month' => $m,
                'label' => MeiReference::monthName($m),
                'cents' => $cents,
                'input' => number_format($cents / 100, 2, ',', '.'),
            ];
        }

        return view('revenues.index', [
            'business' => $business,
            'year' => $year,
            'revenues' => $revenues,
            'summary' => $summary,
            'monthlyGrid' => $monthlyGrid,
            'currentMonth' => (int) $now->format('Y') === $year ? (int) $now->format('n') : 12,
            'now' => $now,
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
            ->with('status', __('Receita registrada.'));
    }

    public function syncMonthly(Request $request, Business $business, int $year): RedirectResponse
    {
        $this->authorize('update', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $validated = $request->validate([
            'months' => ['required', 'array'],
            'months.*' => ['nullable', 'string', 'max:30'],
        ]);

        $activity = $business->activity === 'comercio_industria'
            ? RevenueActivity::ComercioIndustria
            : RevenueActivity::Servicos;

        $today = CarbonImmutable::now('America/Sao_Paulo');
        $updated = 0;

        foreach ($validated['months'] as $monthKey => $rawValue) {
            $month = (int) $monthKey;
            if ($month < 1 || $month > 12) {
                continue;
            }

            $clean = str_replace(['R$', ' ', '.'], '', trim((string) $rawValue));
            $clean = str_replace(',', '.', $clean);
            if ($clean === '' || ! is_numeric($clean)) {
                continue;
            }

            $targetCents = max(0, (int) round((float) $clean * 100));
            $currentCents = (int) $business->revenues()
                ->whereYear('received_on', $year)
                ->whereMonth('received_on', $month)
                ->sum('amount_cents');

            if ($targetCents === $currentCents) {
                continue;
            }

            $date = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'America/Sao_Paulo');
            if ($date->greaterThan($today)) {
                continue;
            }

            if ($targetCents > $currentCents) {
                $business->revenues()->create([
                    'received_on' => $date->toDateString(),
                    'amount_cents' => $targetCents - $currentCents,
                    'activity' => $activity,
                    'invoice' => RevenueInvoice::SemNota,
                    'note' => __('Ajuste mensal de :month', ['month' => MeiReference::monthInline($month)]),
                ]);
                $updated++;
            } else {
                $business->revenues()
                    ->whereYear('received_on', $year)
                    ->whereMonth('received_on', $month)
                    ->delete();

                if ($targetCents > 0) {
                    $business->revenues()->create([
                        'received_on' => $date->toDateString(),
                        'amount_cents' => $targetCents,
                        'activity' => $activity,
                        'invoice' => RevenueInvoice::SemNota,
                        'note' => __('Receita consolidada de :month', ['month' => MeiReference::monthInline($month)]),
                    ]);
                }
                $updated++;
            }
        }

        $message = $updated > 0 ? __('Valores mensais atualizados.') : __('Nenhuma alteração para salvar.');

        return redirect()
            ->route('revenues.index', ['business' => $business, 'year' => $year])
            ->with('status', $message);
    }

    public function destroy(Business $business, Revenue $revenue): RedirectResponse
    {
        $this->authorize('update', $business);
        abort_unless($revenue->business_id === $business->id, 404);

        $year = (int) $revenue->received_on->format('Y');
        $revenue->delete();

        return redirect()
            ->route('revenues.index', ['business' => $business, 'year' => $year])
            ->with('status', __('Receita removida.'));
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
            fputcsv($out, [__('Relatório mensal de receitas brutas').' - '.$year], ';');
            fputcsv($out, [__('Mês'), __('Comércio/indústria com nota (R$)'), __('Comércio/indústria sem nota (R$)'), __('Serviços com nota (R$)'), __('Serviços sem nota (R$)'), __('Total do mês (R$)')], ';');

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
                __('Total do ano'),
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
                'label' => MeiReference::monthName($m),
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
