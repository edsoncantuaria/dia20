<?php

namespace App\Models;

use App\Domain\Obligations\ObligationKind;
use Carbon\CarbonInterface;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $business_id
 * @property ObligationKind $kind
 * @property string $competence
 * @property CarbonInterface|null $paid_on
 * @property int|null $amount_cents
 * @property string|null $note
 * @property-read Business $business
 */
#[Fillable(['business_id', 'kind', 'competence', 'paid_on', 'amount_cents', 'note'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'paid_on' => 'date:Y-m-d',
            'amount_cents' => 'integer',
            'kind' => ObligationKind::class,
        ];
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
