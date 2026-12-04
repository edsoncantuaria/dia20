<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\ObligationStatus;
use App\Domain\Revenue\RevenueLimit;
use App\Models\Business;
use App\Models\Payment;
use App\Models\User;
use App\Support\ObligationPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $business = $this->businessFor($request);
        if (! $business) {
            return redirect()->route('onboarding');
        }

        return redirect()->route('year.show', ['year' => (int) now('America/Sao_Paulo')->format('Y')]);
    }

    public function year(Request $request, int $year): View|RedirectResponse
    {
        $business = $this->businessFor($request);
        if (! $business) {
            return redirect()->route('onboarding');
        }

        abort_unless($year >= 2000 && $year <= 2100, 404);

        $presenters = $this->presentersForYear($business, $year);
        $byMonth = [];
        foreach ($presenters as $presenter) {
            $month = (int) $presenter->obligation->nominalDueDate->format('n');
            $byMonth[$month][] = $presenter;
        }

        $now = CarbonImmutable::now('America/Sao_Paulo');
        $upcoming = array_values(array_filter($presenters, function (ObligationPresenter $p) {
            return $p->status === ObligationStatus::DueSoon
                || $p->status === ObligationStatus::Overdue;
        }));

        $revenueTotal = (int) $business->revenues()->whereYear('received_on', $year)->sum('amount_cents');
        $revenueSummary = null;
        if ($revenueTotal > 0) {
            $openedAt = CarbonImmutable::parse($business->opened_at->toDateString(), 'America/Sao_Paulo');
            $limit = RevenueLimit::limitCents($openedAt->toDateTimeImmutable(), $year);
            $revenueSummary = [
                'total' => $revenueTotal,
                'limit' => $limit,
                'band' => RevenueLimit::band($revenueTotal, $limit),
            ];
        }

        return view('year', [
            'business' => $business,
            'year' => $year,
            'byMonth' => $byMonth,
            'upcoming' => $upcoming,
            'now' => $now,
            'revenueSummary' => $revenueSummary,
        ]);
    }

    public function month(Request $request, int $year, int $month): View|RedirectResponse
    {
        $business = $this->businessFor($request);
        if (! $business) {
            return redirect()->route('onboarding');
        }

        abort_unless($year >= 2000 && $year <= 2100, 404);
        abort_unless($month >= 1 && $month <= 12, 404);

        $presenters = $this->presentersForYear($business, $year);
        $monthPresenters = array_values(array_filter($presenters, function (ObligationPresenter $p) use ($month) {
            return (int) $p->obligation->nominalDueDate->format('n') === $month;
        }));

        $now = CarbonImmutable::now('America/Sao_Paulo');

        return view('month', [
            'business' => $business,
            'year' => $year,
            'month' => $month,
            'obligations' => $monthPresenters,
            'now' => $now,
        ]);
    }

    /**
     * @return list<ObligationPresenter>
     */
    private function presentersForYear(Business $business, int $year): array
    {
        $obligations = $business->obligationsForYear($year);
        $payments = $business->payments()->get();

        $today = CarbonImmutable::now('America/Sao_Paulo');
        $presenters = [];

        foreach ($obligations as $obligation) {
            $payment = $payments->first(
                fn (Payment $p): bool => $p->kind === $obligation->kind && $p->competence === $obligation->competence
            );

            $presenters[] = ObligationPresenter::from($obligation, $payment, $today);
        }

        return $presenters;
    }

    private function businessFor(Request $request): ?Business
    {
        /** @var User $user */
        $user = $request->user();

        $business = $user->businesses()->first();

        return $business instanceof Business ? $business : null;
    }
}
