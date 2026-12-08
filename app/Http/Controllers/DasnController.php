<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\ObligationKind;
use App\Domain\Revenue\RevenueLimit;
use App\Models\Business;
use App\Models\Payment;
use App\Models\ReminderPreference;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DasnController extends Controller
{
    public function show(Business $business, int $year): View
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $calendarYear = $year - 1;
        $now = CarbonImmutable::now('America/Sao_Paulo');
        $dueDate = CarbonImmutable::create($year, 5, 31, 0, 0, 0, 'America/Sao_Paulo');
        $daysLeft = (int) $now->startOfDay()->diffInDays($dueDate->startOfDay(), false);

        $totalRevenue = (int) $business->revenues()
            ->whereYear('received_on', $calendarYear)
            ->sum('amount_cents');

        $openedAt = CarbonImmutable::parse($business->opened_at->toDateString(), 'America/Sao_Paulo');
        $limit = RevenueLimit::limitCents($openedAt->toDateTimeImmutable(), $calendarYear);
        if ($limit <= 0) {
            $limit = RevenueLimit::ANNUAL_LIMIT_CENTS;
        }
        $pct = (int) round(RevenueLimit::percentage($totalRevenue, $limit));

        $payment = $business->payments()
            ->where('kind', ObligationKind::Dasn->value)
            ->where('competence', (string) $calendarYear)
            ->first();

        $preferences = $business->reminderPreference ?? ReminderPreference::create([
            'business_id' => $business->id,
            'remind_7d' => true,
            'remind_3d' => true,
            'remind_on_day' => true,
            'remind_dasn' => true,
            'has_employee' => false,
            'remind_esocial' => true,
        ]);

        return view('dasn.show', [
            'business' => $business,
            'year' => $year,
            'calendarYear' => $calendarYear,
            'now' => $now,
            'dueDate' => $dueDate,
            'daysLeft' => $daysLeft,
            'totalRevenue' => $totalRevenue,
            'limit' => $limit,
            'pct' => $pct,
            'payment' => $payment instanceof Payment ? $payment : null,
            'preferences' => $preferences,
        ]);
    }
}
