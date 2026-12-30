<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\ObligationKind;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Business;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Business $business): RedirectResponse
    {
        $this->authorize('update', $business);

        $data = $request->validated();
        $kind = ObligationKind::from($data['kind']);
        $competence = $data['competence'];

        $this->ensureObligationExists($business, $kind, $competence);

        $business->payments()->updateOrCreate(
            [
                'kind' => $kind->value,
                'competence' => $competence,
            ],
            [
                'paid_on' => $data['paid_on'],
                'amount_cents' => $data['amount_cents'] ?? null,
                'note' => $data['note'] ?? null,
            ],
        );

        return back()->with('status', __('Pagamento registrado.'));
    }

    public function destroy(Business $business, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $business);

        abort_unless($payment->business_id === $business->id, 404);

        $payment->delete();

        return back()->with('status', __('Pagamento desfeito.'));
    }

    private function ensureObligationExists(Business $business, ObligationKind $kind, string $competence): void
    {
        $years = $this->candidateYears($kind, $competence);

        foreach ($years as $year) {
            foreach ($business->obligationsForYear($year) as $obligation) {
                if ($obligation->kind === $kind && $obligation->competence === $competence) {
                    return;
                }
            }
        }

        abort(422, __('Obrigação inválida para este MEI.'));
    }

    /**
     * @return list<int>
     */
    private function candidateYears(ObligationKind $kind, string $competence): array
    {
        if ($kind === ObligationKind::Dasn) {
            $year = (int) $competence;

            return [$year + 1];
        }

        $year = (int) substr($competence, 0, 4);
        $month = (int) substr($competence, 5, 2);
        $dueYear = $month === 12 ? $year + 1 : $year;
        // due date is month+1 in same year, except Dec competence due Jan next year
        $dueYear = $month === 12 ? $year + 1 : $year;

        return [$dueYear];
    }
}
