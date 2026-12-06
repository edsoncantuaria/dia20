<?php

use App\Domain\Obligations\Calendar;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CnpjController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReminderPreferenceController;
use App\Http\Controllers\RevenueController;
use Carbon\CarbonImmutable;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

Route::get('/', function () {
    $year = (int) now('America/Sao_Paulo')->format('Y');
    $demoOpenedAt = CarbonImmutable::create(2024, 3, 10, 0, 0, 0, 'America/Sao_Paulo');
    $obligations = Calendar::forYear($year, $demoOpenedAt);
    $byMonth = [];
    foreach ($obligations as $obligation) {
        $month = (int) $obligation->nominalDueDate->format('n');
        $byMonth[$month][] = $obligation;
    }
    $demoStatuses = [
        1 => 'paid', 2 => 'paid', 3 => 'paid', 4 => 'overdue', 5 => 'due_soon',
        6 => 'open', 7 => 'open', 8 => 'open', 9 => 'open', 10 => 'open', 11 => 'open', 12 => 'open',
    ];

    return view('welcome', [
        'demoYear' => $year,
        'demoByMonth' => $byMonth,
        'demoStatuses' => $demoStatuses,
        'demoBusinessName' => 'Ateliê Aurora (exemplo)',
    ]);
})->name('home');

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

    Route::get('/consulta/cnpj/{cnpj}', [CnpjController::class, 'show'])->middleware('throttle:cnpj')->name('cnpj.show');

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
    Route::delete('/negocio/{business}/faturamento/{revenue}', [RevenueController::class, 'destroy'])
        ->name('revenues.destroy');
    Route::get('/negocio/{business}/faturamento/{year}/exportar.csv', [RevenueController::class, 'csv'])
        ->whereNumber('year')
        ->name('revenues.csv');

    Route::get('/conta', [AccountController::class, 'show'])->name('account.show');
    Route::put('/conta/senha', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::delete('/conta', [AccountController::class, 'destroy'])->name('account.destroy');
    Route::get('/conta/exportar', [AccountController::class, 'export'])->name('account.export');
});
