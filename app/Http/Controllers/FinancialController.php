<?php

namespace App\Http\Controllers;

use App\Domain\Obligations\MeiReference;
use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Http\Requests\StoreExpenseRequest;
use App\Models\Business;
use App\Models\Expense;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialController extends Controller
{
    /** @var list<string> */
    private const CATEGORIES = ['Vendas', 'Serviços', 'Materiais', 'Aluguel', 'Contas', 'Transporte', 'Outros'];

    public function index(Request $request, Business $business, int $year): View
    {
        $this->authorize('view', $business);
        abort_unless($year >= 2000 && $year <= 2100, 404);

        $now = CarbonImmutable::now('America/Sao_Paulo');
        $defaultMonth = (int) $now->format('Y') === $year ? (int) $now->format('n') : 1;
        $month = (int) $request->query('mes', (string) $defaultMonth);
        if ($month < 1 || $month > 12) {
            $month = $defaultMonth;
        }

        $revenues = $business->revenues()
            ->whereYear('received_on', $year)
            ->whereMonth('received_on', $month)
            ->orderByDesc('received_on')
            ->orderByDesc('id')
            ->get();

        $expenses = $business->expenses()
            ->whereYear('spent_on', $year)
            ->whereMonth('spent_on', $month)
            ->orderByDesc('spent_on')
            ->orderByDesc('id')
            ->get();

        $totalIn = (int) $revenues->sum('amount_cents');
        $totalOut = (int) $expenses->sum('amount_cents');
        $balance = $totalIn - $totalOut;

        $entries = [];
        foreach ($revenues as $rev) {
            $entries[] = [
                'type' => 'in',
                'id' => $rev->id,
                'date' => $rev->received_on->format('Y-m-d'),
                'date_label' => $rev->received_on->format('d/m/Y'),
                'description' => $rev->note ?: $rev->activity->label(),
                'category' => $rev->activity === RevenueActivity::Servicos ? 'Serviços' : 'Vendas',
                'amount_cents' => $rev->amount_cents,
                'delete_url' => route('revenues.destroy', ['business' => $business, 'revenue' => $rev]),
            ];
        }
        foreach ($expenses as $exp) {
            $entries[] = [
                'type' => 'out',
                'id' => $exp->id,
                'date' => $exp->spent_on->format('Y-m-d'),
                'date_label' => $exp->spent_on->format('d/m/Y'),
                'description' => $exp->description,
                'category' => $exp->category,
                'amount_cents' => $exp->amount_cents,
                'delete_url' => route('expenses.destroy', ['business' => $business, 'expense' => $exp]),
            ];
        }

        usort($entries, static fn (array $a, array $b): int => strcmp($b['date'], $a['date']));

        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;
        $nextMonth = $month === 12 ? 1 : $month + 1;
        $nextYear = $month === 12 ? $year + 1 : $year;

        $defaultDate = ($year === (int) $now->format('Y') && $month === (int) $now->format('n'))
            ? $now->toDateString()
            : sprintf('%04d-%02d-15', $year, $month);

        return view('financial.index', [
            'business' => $business,
            'year' => $year,
            'month' => $month,
            'monthName' => MeiReference::monthName($month),
            'prevMonth' => $prevMonth,
            'prevYear' => $prevYear,
            'prevMonthName' => MeiReference::monthName($prevMonth),
            'nextMonth' => $nextMonth,
            'nextYear' => $nextYear,
            'nextMonthName' => MeiReference::monthName($nextMonth),
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'balance' => $balance,
            'entries' => $entries,
            'categories' => self::CATEGORIES,
            'defaultDate' => $defaultDate,
            'now' => $now,
        ]);
    }

    public function storeExpense(StoreExpenseRequest $request, Business $business): RedirectResponse
    {
        $this->authorize('update', $business);

        $data = $request->validated();

        $business->expenses()->create([
            'spent_on' => $data['spent_on'],
            'amount_cents' => $data['amount_cents'],
            'category' => $data['category'],
            'description' => $data['description'],
        ]);

        $date = CarbonImmutable::parse($data['spent_on']);

        return redirect()
            ->route('financial.index', ['business' => $business, 'year' => $date->year, 'mes' => $date->month])
            ->with('status', __('Despesa registrada.'));
    }

    public function storeRevenue(Request $request, Business $business): RedirectResponse
    {
        $this->authorize('update', $business);

        $rawAmount = trim((string) $request->input('amount_brl', ''));
        $normalized = str_replace(['R$', ' ', '.'], '', $rawAmount);
        $normalized = str_replace(',', '.', $normalized);
        $cents = $request->filled('amount_cents')
            ? (int) $request->input('amount_cents')
            : (is_numeric($normalized) ? (int) round((float) $normalized * 100) : 0);

        $request->merge(['amount_cents' => $cents]);

        $validated = $request->validate([
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:100000000'],
            'category' => ['nullable', 'string', 'max:40'],
            'description' => ['required', 'string', 'max:255'],
        ], [
            'amount_cents.min' => __('O valor da receita deve ser maior que zero.'),
            'description.required' => __('Informe a descrição do lançamento.'),
        ]);

        $category = (string) ($validated['category'] ?? '');
        $activity = match ($category) {
            'Serviços' => RevenueActivity::Servicos,
            'Vendas' => RevenueActivity::ComercioIndustria,
            default => $business->activity === 'comercio_industria'
                ? RevenueActivity::ComercioIndustria
                : RevenueActivity::Servicos,
        };

        $business->revenues()->create([
            'received_on' => $validated['received_on'],
            'amount_cents' => $validated['amount_cents'],
            'activity' => $activity,
            'invoice' => RevenueInvoice::SemNota,
            'note' => trim((string) $validated['description']),
        ]);

        $date = CarbonImmutable::parse((string) $validated['received_on']);

        return redirect()
            ->route('financial.index', ['business' => $business, 'year' => $date->year, 'mes' => $date->month])
            ->with('status', __('Receita registrada.'));
    }

    public function destroyExpense(Business $business, Expense $expense): RedirectResponse
    {
        $this->authorize('update', $business);
        abort_unless($expense->business_id === $business->id, 404);

        $date = CarbonImmutable::parse($expense->spent_on->toDateString());
        $expense->delete();

        return redirect()
            ->route('financial.index', ['business' => $business, 'year' => $date->year, 'mes' => $date->month])
            ->with('status', __('Despesa removida.'));
    }
}
