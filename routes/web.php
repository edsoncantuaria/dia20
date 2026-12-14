<?php

use App\Domain\Obligations\Calendar;
use App\Domain\Obligations\MeiReference;
use App\Domain\Obligations\ObligationKind;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CnpjConsultationController;
use App\Http\Controllers\CnpjController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DasnController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FinancialController;
use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NfseDocumentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReminderPreferenceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RevenueController;
use App\Http\Controllers\SimulatorController;
use App\Http\Controllers\TaxController;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $now = CarbonImmutable::now('America/Sao_Paulo');
    $year = (int) $now->format('Y');
    $demoOpenedAt = CarbonImmutable::create(2024, 1, 15, 0, 0, 0, 'America/Sao_Paulo');
    $obligations = Calendar::forYear($year, $demoOpenedAt);

    $nextDas = null;
    foreach ($obligations as $ob) {
        if ($ob->kind !== ObligationKind::Das) {
            continue;
        }
        $due = CarbonImmutable::instance($ob->nominalDueDate)->startOfDay();
        if ($due->greaterThanOrEqualTo($now->startOfDay())) {
            $nextDas = $ob;
            break;
        }
    }

    if ($nextDas === null) {
        $nextYearObligations = Calendar::forYear($year + 1, $demoOpenedAt);
        foreach ($nextYearObligations as $ob) {
            if ($ob->kind === ObligationKind::Das) {
                $nextDas = $ob;
                break;
            }
        }
    }

    $effectiveDue = $nextDas !== null
        ? CarbonImmutable::instance($nextDas->fallsOnNonBusinessDay ? $nextDas->nextBusinessDay : $nextDas->nominalDueDate)
        : CarbonImmutable::create($year, 5, 20, 0, 0, 0, 'America/Sao_Paulo');

    $daysUntil = max(0, (int) $now->startOfDay()->diffInDays($effectiveDue->startOfDay(), false));

    // Régua dos 12 meses para a prova interativa da landing (datas reais do calendário;
    // a situação de cada mês é exemplo rotulado, pois a landing não tem pagamentos).
    $reguaMonths = [];
    $reguaIndex = 0;
    $thisMonth = (int) $now->format('n');
    foreach ($obligations as $ob) {
        if ($ob->kind !== ObligationKind::Das) {
            continue;
        }
        $nominal = CarbonImmutable::instance($ob->nominalDueDate);
        $month = (int) $nominal->format('n');
        $effective = $ob->fallsOnNonBusinessDay
            ? CarbonImmutable::instance($ob->nextBusinessDay)
            : $nominal;
        $status = $month < $thisMonth ? 'pago' : 'aberto';
        if ($nextDas !== null && $nominal->isSameDay(CarbonImmutable::instance($nextDas->nominalDueDate))) {
            $status = 'proximo';
            $reguaIndex = count($reguaMonths);
        }
        $reguaMonths[] = [
            'nome' => MeiReference::monthName($month),
            'curto' => MeiReference::monthShort($month),
            'cai' => MeiReference::weekdayName($nominal),
            'desloca' => (bool) $ob->fallsOnNonBusinessDay,
            'vence' => MeiReference::formatShortDate($effective),
            'status' => $status,
        ];
    }

    return view('welcome', [
        'now' => $now,
        'year' => $year,
        'nextDas' => $nextDas,
        'effectiveDue' => $effectiveDue,
        'daysUntil' => $daysUntil,
        'guideLabel' => MeiReference::formatBrl(MeiReference::dasAmountCents('servicos')),
        'reguaMonths' => $reguaMonths,
        'reguaIndex' => $reguaIndex,
    ]);
})->name('home');

Route::get('/simulador', [SimulatorController::class, 'show'])->name('simulator.show');

Route::middleware('guest')->group(function () {
    Route::get('/registro', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/registro', [RegisteredUserController::class, 'store'])->middleware('throttle:register');

    Route::get('/entrar', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/entrar', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');

    Route::get('/esqueci-senha', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/esqueci-senha', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/redefinir-senha/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/redefinir-senha', [NewPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/onboarding', [BusinessController::class, 'create'])->name('onboarding');
    Route::post('/onboarding', [BusinessController::class, 'store'])->name('onboarding.store');
    Route::put('/negocio/{business}', [BusinessController::class, 'update'])->name('businesses.update');

    Route::get('/consulta/cnpj/{cnpj}', [CnpjController::class, 'show'])->middleware('throttle:cnpj')->name('cnpj.show');
    Route::get('/negocio/{business}/consulta-cnpj', [CnpjConsultationController::class, 'index'])
        ->name('cnpj.consultation');
    Route::post('/negocio/{business}/consulta-cnpj', [CnpjConsultationController::class, 'store'])
        ->middleware('throttle:cnpj')
        ->name('cnpj.consultation.store');
    Route::delete('/negocio/{business}/consulta-cnpj/historico', [CnpjConsultationController::class, 'clearHistory'])
        ->name('cnpj.consultation.clear');

    Route::get('/painel', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/ano/{year}', [DashboardController::class, 'year'])
        ->whereNumber('year')
        ->name('year.show');
    Route::get('/ano/{year}/{month}', [DashboardController::class, 'month'])
        ->whereNumber('year')
        ->whereNumber('month')
        ->name('month.show');

    Route::post('/negocio/{business}/pagamentos', [PaymentController::class, 'store'])->name('payments.store');
    Route::delete('/negocio/{business}/pagamentos/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');

    Route::get('/negocio/{business}/preferencias', [ReminderPreferenceController::class, 'edit'])->name('preferences.edit');
    Route::put('/negocio/{business}/preferencias', [ReminderPreferenceController::class, 'update'])->name('preferences.update');

    Route::get('/negocio/{business}/ano/{year}/exportar.ics', [ExportController::class, 'ics'])
        ->whereNumber('year')
        ->name('export.ics');
    Route::get('/negocio/{business}/ano/{year}/exportar.csv', [ExportController::class, 'csv'])
        ->whereNumber('year')
        ->name('export.csv');

    Route::get('/negocio/{business}/faturamento/{year}', [RevenueController::class, 'index'])
        ->whereNumber('year')
        ->name('revenues.index');
    Route::post('/negocio/{business}/faturamento', [RevenueController::class, 'store'])
        ->name('revenues.store');
    Route::post('/negocio/{business}/faturamento/{year}/mensal', [RevenueController::class, 'syncMonthly'])
        ->whereNumber('year')
        ->name('revenues.monthly.sync');
    Route::delete('/negocio/{business}/faturamento/{revenue}', [RevenueController::class, 'destroy'])
        ->name('revenues.destroy');
    Route::get('/negocio/{business}/faturamento/{year}/exportar.csv', [RevenueController::class, 'csv'])
        ->whereNumber('year')
        ->name('revenues.csv');

    Route::get('/negocio/{business}/financeiro/{year}', [FinancialController::class, 'index'])
        ->whereNumber('year')
        ->name('financial.index');
    Route::post('/negocio/{business}/financeiro/despesas', [FinancialController::class, 'storeExpense'])
        ->name('expenses.store');
    Route::delete('/negocio/{business}/financeiro/despesas/{expense}', [FinancialController::class, 'destroyExpense'])
        ->name('expenses.destroy');
    Route::post('/negocio/{business}/financeiro/receitas', [FinancialController::class, 'storeRevenue'])
        ->name('financial.revenues.store');

    Route::get('/negocio/{business}/dasn/{year}', [DasnController::class, 'show'])
        ->whereNumber('year')
        ->name('dasn.show');

    Route::get('/negocio/{business}/notas', [InvoiceController::class, 'index'])
        ->name('invoices.index');
    Route::post('/negocio/{business}/notas', [InvoiceController::class, 'store'])
        ->name('invoices.store');
    Route::post('/negocio/{business}/notas/xml', [NfseDocumentController::class, 'store'])
        ->name('invoices.documents.store');
    Route::get('/negocio/{business}/notas/{document}', [NfseDocumentController::class, 'show'])
        ->name('invoices.documents.show');
    Route::put('/negocio/{business}/notas/{document}', [NfseDocumentController::class, 'complete'])
        ->name('invoices.documents.complete');
    Route::get('/negocio/{business}/notas/{document}/xml', [NfseDocumentController::class, 'downloadXml'])
        ->name('invoices.documents.xml');
    Route::delete('/negocio/{business}/notas/{document}', [NfseDocumentController::class, 'destroy'])
        ->name('invoices.documents.destroy');

    Route::get('/negocio/{business}/documentos', [DocumentController::class, 'index'])
        ->name('documents.index');

    Route::get('/negocio/{business}/relatorios', [ReportController::class, 'index'])
        ->name('reports.index');
    Route::get('/negocio/{business}/relatorios/mensal/{year}/{month}.pdf', [ReportController::class, 'monthlyPdf'])
        ->whereNumber('year')
        ->whereNumber('month')
        ->name('reports.monthly.pdf');
    Route::get('/negocio/{business}/relatorios/categoria/{year}.pdf', [ReportController::class, 'categoryPdf'])
        ->whereNumber('year')
        ->name('reports.category.pdf');
    Route::get('/negocio/{business}/relatorios/dasn/{year}.pdf', [ReportController::class, 'dasnPdf'])
        ->whereNumber('year')
        ->name('reports.dasn.pdf');

    Route::get('/negocio/{business}/imposto/{year}', [TaxController::class, 'show'])
        ->whereNumber('year')
        ->name('tax.show');

    Route::get('/parcelamento', [InstallmentController::class, 'index'])
        ->name('installments.index');
    Route::get('/negocio/{business}/parcelamento', [InstallmentController::class, 'show'])
        ->name('installments.show');

    Route::get('/conta', [AccountController::class, 'show'])->name('account.show');
    Route::put('/conta/senha', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::delete('/conta', [AccountController::class, 'destroy'])->name('account.destroy');
    Route::get('/conta/exportar', [AccountController::class, 'export'])->name('account.export');
});
