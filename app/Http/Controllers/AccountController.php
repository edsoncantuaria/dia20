<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteAccountRequest;
use App\Http\Requests\UpdatePasswordRequest;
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
        return view('account', [
            'user' => $request->user(),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return back()->with('status', 'Senha atualizada.');
    }

    public function destroy(DeleteAccountRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Sua conta foi apagada.');
    }

    public function export(Request $request): Response
    {
        $user = $request->user();
        $user->load(['businesses.payments', 'businesses.reminderPreference']);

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

            $businesses[] = [
                'name' => $business->name,
                'cnpj' => $business->cnpj,
                'opened_at' => $business->opened_at->format('Y-m-d'),
                'activity' => $business->activity,
                'reminder_preference' => $pref instanceof ReminderPreference ? [
                    'remind_7d' => $pref->remind_7d,
                    'remind_3d' => $pref->remind_3d,
                    'remind_on_day' => $pref->remind_on_day,
                ] : null,
                'payments' => $payments,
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
