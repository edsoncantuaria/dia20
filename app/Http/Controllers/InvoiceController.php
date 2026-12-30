<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\MeiReference;
use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Business;
use App\Models\NfseDocument;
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

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('situacao', 'todas');
        if (! in_array($status, ['todas', NfseDocument::STATUS_ORGANIZADA, NfseDocument::STATUS_REVISAR], true)) {
            $status = 'todas';
        }

        $documentsQuery = $business->nfseDocuments()->orderByDesc('competence_on')->orderByDesc('id');
        if ($status !== 'todas') {
            $documentsQuery->where('status', $status);
        }
        if ($search !== '') {
            $like = '%'.$search.'%';
            $digits = preg_replace('/\D/', '', $search) ?? '';
            $documentsQuery->where(function ($query) use ($like, $digits) {
                $query->where('number', 'like', $like)
                    ->orWhere('taker_name', 'like', $like)
                    ->orWhere('service_description', 'like', $like)
                    ->orWhere('original_filename', 'like', $like);
                if ($digits !== '') {
                    $query->orWhere('taker_document', 'like', '%'.$digits.'%');
                }
            });
        } else {
            // Competência do mês em tela; "revisar" sem competência aparece sempre,
            // para nenhum XML enviado ficar escondido em outro mês.
            $documentsQuery->where(function ($query) use ($year, $month) {
                $query->where(function ($inner) use ($year, $month) {
                    $inner->whereYear('competence_on', $year)->whereMonth('competence_on', $month);
                })->orWhere(function ($inner) {
                    $inner->where('status', NfseDocument::STATUS_REVISAR)->whereNull('competence_on');
                });
            });
        }

        $documents = $documentsQuery->get();
        $organized = $documents->where('status', NfseDocument::STATUS_ORGANIZADA);

        return view('invoices.index', [
            'business' => $business,
            'year' => $year,
            'month' => $month,
            'monthName' => MeiReference::monthName($month),
            'invoices' => $invoices,
            'totalInvoices' => $totalInvoices,
            'totalMonthRevenue' => $totalMonthRevenue,
            'documents' => $documents,
            'documentsTotal' => (int) $organized->sum('amount_cents'),
            'documentsIssTotal' => (int) $organized->sum('iss_cents'),
            'reviewCount' => $business->nfseDocuments()->where('status', NfseDocument::STATUS_REVISAR)->count(),
            'search' => $search,
            'status' => $status,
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
            ->with('status', __('Nota registrada. Lembre-se de emitir a NFS-e oficial no portal do governo.'));
    }
}
