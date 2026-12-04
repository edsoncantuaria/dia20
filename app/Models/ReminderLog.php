<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $business_id
 * @property string $kind
 * @property string $competence
 * @property string $channel
 * @property CarbonInterface $sent_on
 * @property-read Business $business
 */
#[Fillable(['business_id', 'kind', 'competence', 'channel', 'sent_on'])]
class ReminderLog extends Model
{
    protected function casts(): array
    {
        return [
            'sent_on' => 'date:Y-m-d',
        ];
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
