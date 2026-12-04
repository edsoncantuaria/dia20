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

        $preferences->update([
            'remind_7d' => $request->boolean('remind_7d'),
            'remind_3d' => $request->boolean('remind_3d'),
            'remind_on_day' => $request->boolean('remind_on_day'),
        ]);

        return back()->with('status', 'Preferências de lembrete salvas.');
    }
}
