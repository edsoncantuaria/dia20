<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Http\Requests\UpdateBusinessRequest;
use App\Models\Business;
use App\Models\ReminderPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BusinessController extends Controller
{
    public function create(): View|RedirectResponse
    {
        $business = auth()->user()->businesses()->first();

        if ($business) {
            return redirect()->route('dashboard');
        }

        return view('onboarding');
    }

    public function store(StoreBusinessRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->businesses()->exists()) {
            return redirect()->route('dashboard');
        }

        /** @var Business $business */
        $business = $user->businesses()->create($request->validated());

        ReminderPreference::create([
            'business_id' => $business->id,
            'remind_7d' => true,
            'remind_3d' => true,
            'remind_on_day' => true,
            'remind_dasn' => true,
            'has_employee' => false,
            'remind_esocial' => true,
        ]);

        return redirect()->route('year.show', ['year' => now()->year])
            ->with('status', __('MEI cadastrado. Você já pode acompanhar seus prazos.'));
    }

    public function update(UpdateBusinessRequest $request, Business $business): RedirectResponse
    {
        $this->authorize('update', $business);

        $business->update($request->validated());

        return back()->with('status', __('Dados do negócio atualizados.'));
    }
}
