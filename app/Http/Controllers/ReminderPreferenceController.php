<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateReminderPreferencesRequest;
use App\Models\Business;
use App\Models\ReminderPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReminderPreferenceController extends Controller
{
    public function edit(Business $business): View
    {
        $this->authorize('update', $business);

        $preferences = $business->reminderPreference ?? ReminderPreference::create([
            'business_id' => $business->id,
            'remind_7d' => true,
            'remind_3d' => true,
            'remind_on_day' => true,
            'remind_dasn' => true,
            'has_employee' => false,
            'remind_esocial' => true,
        ]);

        return view('preferences', [
            'business' => $business,
            'preferences' => $preferences,
        ]);
    }

    public function update(UpdateReminderPreferencesRequest $request, Business $business): RedirectResponse
    {
        $this->authorize('update', $business);

        $preferences = $business->reminderPreference ?? ReminderPreference::create([
            'business_id' => $business->id,
        ]);

        $payload = [];
        foreach (['remind_7d', 'remind_3d', 'remind_on_day', 'remind_dasn', 'has_employee', 'remind_esocial'] as $field) {
            if ($request->has($field)) {
                $payload[$field] = $request->boolean($field);
            }
        }

        if ($payload !== []) {
            $preferences->update($payload);
        }

        return back()->with('status', __('Preferências de lembrete salvas.'));
    }
}
