<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\MeiReference;
use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Business;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request, Business $business): View
    {
        $this->authorize('view', $business);

        $now = CarbonImmutable::now('America/Sao_Paulo');
        $year = (int) $request->query('ano', (string) $now->year);
        $month = (int) $request->query('mes', (string) $now->month);
        if ($year < 2000 || $year > 2100) {
            $year = $now->year;
        }
        if ($month < 1 || $month > 12) {
            $month = $now->month;
        }

        $invoices = $business->revenues()
            ->where('invoice', RevenueInvoice::ComNota->value)
            ->whereYear('received_on', $year)
            ->whereMonth('received_on', $month)
            ->orderByDesc('received_on')
            ->orderByDesc('id')
            ->get();

        $totalInvoices = (int) $invoices->sum('amount_cents');
        $totalMonthRevenue = (int) $business->revenues()
            ->whereYear('received_on', $year)
            ->whereMonth('received_on', $month)
            ->sum('amount_cents');

        return view('invoices.index', [
            'business' => $business,
            'year' => $year,
            'month' => $month,
            'monthName' => MeiReference::monthName($month),
            'invoices' => $invoices,
            'totalInvoices' => $totalInvoices,
            'totalMonthRevenue' => $totalMonthRevenue,
            'now' => $now,
        ]);
    }

    public function store(StoreInvoiceRequest $request, Business $business): RedirectResponse
    {
        $this->authorize('update', $business);

        $data = $request->validated();
        $date = CarbonImmutable::parse((string) $data['issued_on']);

        $number = $data['invoice_number'] ?? null;
        if ($number === null) {
            $count = $business->revenues()->where('invoice', RevenueInvoice::ComNota->value)->count();
            $number = (string) ($count + 1);
        }

        $note = $data['description'];
        if (! empty($data['client'])) {
            $note = $data['description'].' — '.$data['client'];
        }

        $activity = $business->activity === 'comercio_industria'
            ? RevenueActivity::ComercioIndustria
            : RevenueActivity::Servicos;

        $business->revenues()->create([
            'received_on' => $date->toDateString(),
            'amount_cents' => $data['amount_cents'],
            'activity' => $activity,
            'invoice' => RevenueInvoice::ComNota,
            'invoice_number' => $number,
            'note' => mb_substr((string) $note, 0, 255),
        ]);

        return redirect()
            ->route('invoices.index', ['business' => $business, 'ano' => $date->year, 'mes' => $date->month])
            ->with('status', 'Nota registrada. Lembre-se de emitir a NFS-e oficial no portal do governo.');
    }
}
