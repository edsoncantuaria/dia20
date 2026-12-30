<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteAccountRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Models\Business;
use App\Models\ReminderPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $business = $user->businesses()->first();
        $preferences = null;

        if ($business instanceof Business) {
            $preferences = $business->reminderPreference ?? ReminderPreference::create([
                'business_id' => $business->id,
                'remind_7d' => true,
                'remind_3d' => true,
                'remind_on_day' => true,
                'remind_dasn' => true,
                'has_employee' => false,
                'remind_esocial' => true,
            ]);
        }

        return view('account', [
            'user' => $user,
            'business' => $business,
            'preferences' => $preferences,
            'currentYear' => (int) now('America/Sao_Paulo')->format('Y'),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return back()->with('status', __('Senha atualizada.'));
    }

    public function destroy(DeleteAccountRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', __('Sua conta foi apagada.'));
    }

    public function export(Request $request): Response
    {
        $user = $request->user();
        $user->load(['businesses.payments', 'businesses.revenues', 'businesses.expenses', 'businesses.reminderPreference']);

        $businesses = [];
        foreach ($user->businesses as $business) {
            $pref = $business->reminderPreference;
            $payments = [];
            foreach ($business->payments as $payment) {
                $payments[] = [
                    'kind' => $payment->kind->value,
                    'competence' => $payment->competence,
                    'paid_on' => $payment->paid_on?->format('Y-m-d'),
                    'amount_cents' => $payment->amount_cents,
                    'note' => $payment->note,
                ];
            }

            $revenues = [];
            foreach ($business->revenues as $revenue) {
                $revenues[] = [
                    'received_on' => $revenue->received_on->format('Y-m-d'),
                    'amount_cents' => $revenue->amount_cents,
                    'activity' => $revenue->activity->value,
                    'invoice' => $revenue->invoice->value,
                    'invoice_number' => $revenue->invoice_number,
                    'note' => $revenue->note,
                ];
            }

            $expenses = [];
            foreach ($business->expenses as $expense) {
                $expenses[] = [
                    'spent_on' => $expense->spent_on->format('Y-m-d'),
                    'amount_cents' => $expense->amount_cents,
                    'category' => $expense->category,
                    'description' => $expense->description,
                ];
            }

            $businesses[] = [
                'name' => $business->name,
                'cnpj' => $business->cnpj,
                'opened_at' => $business->opened_at->format('Y-m-d'),
                'activity' => $business->activity,
                'reminder_preference' => $pref instanceof ReminderPreference ? [
                    'remind_7d' => $pref->remind_7d,
                    'remind_3d' => $pref->remind_3d,
                    'remind_on_day' => $pref->remind_on_day,
                    'remind_dasn' => $pref->remind_dasn,
                    'has_employee' => $pref->has_employee,
                    'remind_esocial' => $pref->remind_esocial,
                ] : null,
                'payments' => $payments,
                'revenues' => $revenues,
                'expenses' => $expenses,
            ];
        }

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'businesses' => $businesses,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="dia20-dados.json"',
        ]);
    }
}
