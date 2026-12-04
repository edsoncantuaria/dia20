<?php

namespace App\Models;

use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use Carbon\CarbonInterface;
use Database\Factories\RevenueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $business_id
 * @property CarbonInterface $received_on
 * @property int $amount_cents
 * @property RevenueActivity $activity
 * @property RevenueInvoice $invoice
 * @property string|null $invoice_number
 * @property string|null $customer_document
 * @property string|null $note
 * @property-read Business $business
 */
#[Fillable(['business_id', 'received_on', 'amount_cents', 'activity', 'invoice', 'invoice_number', 'customer_document', 'note'])]
class Revenue extends Model
{
    /** @use HasFactory<RevenueFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'received_on' => 'date:Y-m-d',
            'amount_cents' => 'integer',
            'activity' => RevenueActivity::class,
            'invoice' => RevenueInvoice::class,
        ];
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
