<?php

namespace App\Http\Controllers;

use App\Models\Business;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class TaxController extends Controller
{
    public function show(Business $business, int $year): View
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $calendarYear = $year - 1;
        $now = CarbonImmutable::now('America/Sao_Paulo');

        $grossRevenueCents = (int) $business->revenues()
            ->whereYear('received_on', $calendarYear)
            ->sum('amount_cents');

        $expensesCents = (int) $business->expenses()
            ->whereYear('spent_on', $calendarYear)
            ->sum('amount_cents');

        $defaultActivity = match ($business->activity) {
            'comercio_industria' => 'comercio',
            default => 'servicos',
        };

        return view('tax.show', [
            'business' => $business,
            'year' => $year,
            'calendarYear' => $calendarYear,
            'now' => $now,
            'grossRevenueCents' => $grossRevenueCents,
            'expensesCents' => $expensesCents,
            'defaultActivity' => $defaultActivity,
        ]);
    }
}
