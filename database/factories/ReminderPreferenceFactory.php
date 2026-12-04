<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\ReminderPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReminderPreference>
 */
class ReminderPreferenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'remind_7d' => true,
            'remind_3d' => true,
            'remind_on_day' => true,
        ];
    }
}
