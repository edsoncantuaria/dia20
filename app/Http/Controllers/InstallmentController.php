<?php

namespace App\Http\Controllers;

use App\Domain\Installments\InstallmentPlan;
use App\Domain\Obligations\MeiReference;
use App\Domain\Obligations\ObligationKind;
use App\Domain\Obligations\ObligationStatus;
use App\Models\Business;
use App\Models\Payment;
use App\Models\User;
use App\Support\ObligationPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InstallmentController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $business = $user->businesses()->first();

        if (! $business instanceof Business) {
            return redirect()->route('onboarding');
        }

        return redirect()->route('installments.show', $business);
    }

    public function show(Business $business): View
    {
        $this->authorize('view', $business);

        $now = CarbonImmutable::now('America/Sao_Paulo');
        $currentYear = (int) $now->format('Y');
        $openedYear = (int) CarbonImmutable::parse($business->opened_at->toDateString(), 'America/Sao_Paulo')->format('Y');
        $guideCents = MeiReference::dasAmountCents($business->activity);
        $payments = $business->payments()->get();

        $overdueItems = [];
        $competenceYears = [];

        if ($openedYear <= $currentYear) {
            for ($year = $openedYear; $year <= $currentYear; $year++) {
                foreach ($business->obligationsForYear($year) as $obligation) {
                    if ($obligation->kind !== ObligationKind::Das) {
                        continue;
                    }

                    $payment = $payments->first(
                        fn (Payment $p): bool => $p->kind === $obligation->kind && $p->competence === $obligation->competence
                    );

                    $presenter = ObligationPresenter::from($obligation, $payment, $now);

                    if ($presenter->status !== ObligationStatus::Overdue) {
                        continue;
                    }

                    $effectiveDue = $obligation->fallsOnNonBusinessDay
                        ? $obligation->nextBusinessDay
                        : $obligation->nominalDueDate;

                    $competenceYear = (int) substr($obligation->competence, 0, 4);
                    $competenceYears[$competenceYear] = true;

                    $overdueItems[] = [
                        'competence' => $obligation->competence,
                        'competence_label' => MeiReference::competenceLabel($obligation->competence),
                        'competence_year' => $competenceYear,
                        'due_year' => (int) $obligation->nominalDueDate->format('Y'),
                        'due_month' => (int) $obligation->nominalDueDate->format('n'),
                        'effective_due' => $effectiveDue,
                        'effective_due_label' => MeiReference::formatShortDate($effectiveDue).' '.$effectiveDue->format('Y'),
                        'amount_cents' => $guideCents,
                    ];
                }
            }
        }

        ksort($competenceYears);
        $dasnStatusByYear = [];
        foreach (array_keys($competenceYears) as $compYear) {
            $dasnPayment = $payments->first(
                fn (Payment $p): bool => $p->kind === ObligationKind::Dasn && $p->competence === (string) $compYear
            );

            $dasnStatusByYear[$compYear] = [
                'year' => $compYear,
                'sent' => $dasnPayment instanceof Payment,
                'paid_on' => $dasnPayment instanceof Payment ? $dasnPayment->paid_on?->format('d/m/Y') : null,
                'is_current_year' => $compYear >= $currentYear,
                'dasn_due_year' => $compYear + 1,
            ];
        }

        $totalCents = count($overdueItems) * $guideCents;
        $plan = InstallmentPlan::fromTotalCents($totalCents);

        return view('installments.show', [
            'business' => $business,
            'now' => $now,
            'currentYear' => $currentYear,
            'guideCents' => $guideCents,
            'overdueItems' => $overdueItems,
            'dasnStatusByYear' => $dasnStatusByYear,
            'totalCents' => $totalCents,
            'plan' => $plan,
        ]);
    }
}
