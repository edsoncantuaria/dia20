<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $business_id
 * @property int|null $revenue_id
 * @property string $status
 * @property bool $revenue_created
 * @property bool $revenue_created
 * @property string $original_filename
 * @property string $file_hash
 * @property string|null $xml_content
 * @property string|null $layout
 * @property string|null $number
 * @property string|null $verification_code
 * @property CarbonInterface|null $competence_on
 * @property CarbonInterface|null $issued_on
 * @property string|null $provider_document
 * @property string|null $provider_name
 * @property string|null $taker_document
 * @property string|null $taker_name
 * @property string|null $service_code
 * @property string|null $service_description
 * @property int|null $amount_cents
 * @property int|null $iss_cents
 * @property int|null $net_cents
 * @property string|null $municipality
 * @property string|null $parse_error
 * @property-read Business $business
 * @property-read Revenue|null $revenue
 */
#[Fillable([
    'business_id', 'revenue_id', 'status', 'revenue_created', 'original_filename', 'file_hash', 'xml_content',
    'layout', 'number', 'verification_code', 'competence_on', 'issued_on',
    'provider_document', 'provider_name', 'taker_document', 'taker_name',
    'service_code', 'service_description', 'amount_cents', 'iss_cents', 'net_cents',
    'municipality', 'parse_error',
])]
class NfseDocument extends Model
{
    public const STATUS_ORGANIZADA = 'organizada';

    public const STATUS_REVISAR = 'revisar';

    protected function casts(): array
    {
        return [
            'competence_on' => 'date:Y-m-d',
            'issued_on' => 'date:Y-m-d',
            'revenue_created' => 'boolean',
            'amount_cents' => 'integer',
            'iss_cents' => 'integer',
            'net_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Business, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /** @return BelongsTo<Revenue, $this> */
    public function revenue(): BelongsTo
    {
        return $this->belongsTo(Revenue::class);
    }

    public function isOrganizada(): bool
    {
        return $this->status === self::STATUS_ORGANIZADA;
    }

    public function statusLabel(): string
    {
        return $this->isOrganizada() ? __('Organizada') : __('Revisar');
    }

    public function takerDocumentFormatted(): ?string
    {
        return self::formatDocument($this->taker_document);
    }

    public function providerDocumentFormatted(): ?string
    {
        return self::formatDocument($this->provider_document);
    }

    private static function formatDocument(?string $document): ?string
    {
        if ($document === null || $document === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $document) ?? '';

        return match (strlen($digits)) {
            14 => substr($digits, 0, 2).'.'.substr($digits, 2, 3).'.'.substr($digits, 5, 3).'/'.substr($digits, 8, 4).'-'.substr($digits, 12, 2),
            11 => substr($digits, 0, 3).'.'.substr($digits, 3, 3).'.'.substr($digits, 6, 3).'-'.substr($digits, 9, 2),
            default => $document,
        };
    }
}
