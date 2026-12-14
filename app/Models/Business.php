<?php

namespace App\Models;

use App\Domain\Obligations\Calendar;
use App\Domain\Obligations\Obligation;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $cnpj
 * @property CarbonInterface $opened_at
 * @property string $activity
 * @property-read User $user
 * @property-read Collection<int, Payment> $payments
 * @property-read Collection<int, Revenue> $revenues
 * @property-read Collection<int, Expense> $expenses
 * @property-read Collection<int, NfseDocument> $nfseDocuments
 * @property-read ReminderPreference|null $reminderPreference
 */
#[Fillable(['user_id', 'name', 'cnpj', 'opened_at', 'activity'])]
class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'opened_at' => 'date:Y-m-d',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasOne<ReminderPreference, $this> */
    public function reminderPreference(): HasOne
    {
        return $this->hasOne(ReminderPreference::class);
    }

    /** @return HasMany<ReminderLog, $this> */
    public function reminderLogs(): HasMany
    {
        return $this->hasMany(ReminderLog::class);
    }

    /** @return HasMany<Revenue, $this> */
    public function revenues(): HasMany
    {
        return $this->hasMany(Revenue::class);
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** @return HasMany<NfseDocument, $this> */
    public function nfseDocuments(): HasMany
    {
        return $this->hasMany(NfseDocument::class);
    }

    /**
     * @return list<Obligation>
     */
    public function obligationsForYear(int $year): array
    {
        $openedAt = CarbonImmutable::parse($this->opened_at);

        return Calendar::forYear($year, $openedAt);
    }

    public function maskedCnpj(): string
    {
        $digits = preg_replace('/\D/', '', $this->cnpj) ?? '';
        if (strlen($digits) !== 14) {
            return $this->cnpj;
        }

        return substr($digits, 0, 2).'.'.substr($digits, 2, 3).'.'.substr($digits, 5, 3).'/'.substr($digits, 8, 4).'-'.substr($digits, 12, 2);
    }
}
