<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\MeiReference;
use App\Domain\Obligations\ObligationKind;
use App\Domain\Revenue\RevenueLimit;
use App\Models\Business;
use App\Models\Payment;
use App\Models\ReminderPreference;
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
        $dasRows = [];
        $dasnPresenter = null;
        $counts = [
            'paid' => 0,
            'overdue' => 0,
            'due_soon' => 0,
            'open' => 0,
        ];

        foreach ($presenters as $presenter) {
            if ($presenter->obligation->kind === ObligationKind::Dasn) {
                $dasnPresenter = $presenter;

                continue;
            }

            $month = (int) $presenter->obligation->nominalDueDate->format('n');
            $dasRows[$month] = $presenter;
            $counts[$presenter->status->value]++;
        }

        $now = CarbonImmutable::now('America/Sao_Paulo');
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
            'dasRows' => $dasRows,
            'dasnPresenter' => $dasnPresenter,
            'counts' => $counts,
            'guideCents' => MeiReference::dasAmountCents($business->activity),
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

        $dasPresenter = null;
        $dasnPresenter = null;
        foreach ($monthPresenters as $p) {
            if ($p->obligation->kind === ObligationKind::Das) {
                $dasPresenter = $p;
            } else {
                $dasnPresenter = $p;
            }
        }

        $preferences = $business->reminderPreference ?? ReminderPreference::create([
            'business_id' => $business->id,
            'remind_7d' => true,
            'remind_3d' => true,
            'remind_on_day' => true,
            'remind_dasn' => true,
            'has_employee' => false,
            'remind_esocial' => true,
        ]);

        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;
        $nextMonth = $month === 12 ? 1 : $month + 1;
        $nextYear = $month === 12 ? $year + 1 : $year;

        $now = CarbonImmutable::now('America/Sao_Paulo');

        return view('month', [
            'business' => $business,
            'year' => $year,
            'month' => $month,
            'monthName' => MeiReference::monthName($month),
            'obligations' => $monthPresenters,
            'dasPresenter' => $dasPresenter,
            'dasnPresenter' => $dasnPresenter,
            'preferences' => $preferences,
            'guideCents' => MeiReference::dasAmountCents($business->activity),
            'prevYear' => $prevYear,
            'prevMonth' => $prevMonth,
            'prevMonthName' => MeiReference::monthName($prevMonth),
            'nextYear' => $nextYear,
            'nextMonth' => $nextMonth,
            'nextMonthName' => MeiReference::monthName($nextMonth),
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
