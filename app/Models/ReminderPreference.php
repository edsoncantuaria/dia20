<?php

namespace App\Models;

use Database\Factories\ReminderPreferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $business_id
 * @property bool $remind_7d
 * @property bool $remind_3d
 * @property bool $remind_on_day
 * @property bool $remind_dasn
 * @property bool $has_employee
 * @property bool $remind_esocial
 */
#[Fillable(['business_id', 'remind_7d', 'remind_3d', 'remind_on_day', 'remind_dasn', 'has_employee', 'remind_esocial'])]
class ReminderPreference extends Model
{
    /** @use HasFactory<ReminderPreferenceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'remind_7d' => 'boolean',
            'remind_3d' => 'boolean',
            'remind_on_day' => 'boolean',
            'remind_dasn' => 'boolean',
            'has_employee' => 'boolean',
            'remind_esocial' => 'boolean',
        ];
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
