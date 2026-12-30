<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\ObligationStatus;
use App\Models\Business;
use App\Models\Payment;
use App\Support\ObligationPresenter;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DocumentController extends Controller
{
    public function index(Business $business): View
    {
        $this->authorize('view', $business);

        $now = CarbonImmutable::now('America/Sao_Paulo');
        $openedAt = CarbonImmutable::parse($business->opened_at->toDateString(), 'America/Sao_Paulo');
        $diff = $openedAt->diff($now);

        $ageParts = [];
        if ($diff->y > 0) {
            $ageParts[] = $diff->y.' '.($diff->y === 1 ? __('ano') : __('anos'));
        }
        if ($diff->m > 0) {
            $ageParts[] = $diff->m.' '.($diff->m === 1 ? __('mês') : __('meses'));
        }
        $ageLabel = $ageParts !== [] ? implode(' '.__('e').' ', $ageParts) : __('menos de 1 mês');

        $obligations = $business->obligationsForYear($now->year);
        $payments = $business->payments()->get();
        $overdueCount = 0;
        foreach ($obligations as $obligation) {
            $payment = $payments->first(
                fn (Payment $p): bool => $p->kind === $obligation->kind && $p->competence === $obligation->competence
            );
            $presenter = ObligationPresenter::from($obligation, $payment, $now);
            if ($presenter->status === ObligationStatus::Overdue) {
                $overdueCount++;
            }
        }

        return view('documents.index', [
            'business' => $business,
            'now' => $now,
            'openedAt' => $openedAt,
            'ageLabel' => $ageLabel,
            'overdueCount' => $overdueCount,
        ]);
    }
}
