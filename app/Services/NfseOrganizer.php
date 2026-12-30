<?php

namespace App\Services;

use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Models\Business;
use App\Models\NfseDocument;
use App\Models\Revenue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Organiza um XML de NFS-e enviado: deduplica pelo hash do arquivo,
 * guarda o que o parser extraiu e liga a nota ao faturamento do mês.
 * XML que não parseia (ou sem valor/data) fica em "revisar", sem quebrar
 * o envio e sem entrar no faturamento até ser completado na tela.
 */
class NfseOrganizer
{
    public function __construct(private readonly NfseXmlParser $parser) {}

    /** @return array{document: NfseDocument, duplicate: bool} */
    public function organize(Business $business, string $filename, string $xml): array
    {
        $hash = hash('sha256', $xml);

        $existing = $business->nfseDocuments()->where('file_hash', $hash)->first();
        if ($existing !== null) {
            return ['document' => $existing, 'duplicate' => true];
        }

        $attributes = [
            'original_filename' => mb_substr($filename, 0, 255),
            'file_hash' => $hash,
            'xml_content' => $xml,
            'status' => NfseDocument::STATUS_REVISAR,
        ];

        try {
            $parsed = $this->parser->parse($xml);
            $attributes = [...$attributes, ...$parsed];

            $missing = [];
            if (($parsed['amount_cents'] ?? 0) <= 0) {
                $missing[] = __('valor do serviço');
            }
            if ($parsed['competence_on'] === null && $parsed['issued_on'] === null) {
                $missing[] = __('competência ou data de emissão');
            }

            if ($missing === []) {
                $attributes['status'] = NfseDocument::STATUS_ORGANIZADA;
            } else {
                $attributes['parse_error'] = __('Falta no XML: :missing. Complete os dados para organizar.', ['missing' => implode(' '.__('e').' ', $missing)]);
            }
        } catch (NfseParseException $e) {
            $attributes['parse_error'] = __($e->getMessage());
        }

        $document = DB::transaction(function () use ($business, $attributes): NfseDocument {
            $document = $business->nfseDocuments()->create($attributes);

            if ($document->isOrganizada()) {
                $this->linkRevenue($business, $document);
            }

            return $document->refresh();
        });

        return ['document' => $document, 'duplicate' => false];
    }

    /**
     * Completa manualmente uma nota em "revisar" e a organiza.
     *
     * @param  array{number: ?string, competence_on: string, taker_name: ?string,
     *     taker_document: ?string, service_description: ?string, amount_cents: int,
     *     iss_cents: ?int}  $data
     */
    public function complete(Business $business, NfseDocument $document, array $data): NfseDocument
    {
        return DB::transaction(function () use ($business, $document, $data): NfseDocument {
            $document->fill([
                ...$data,
                'status' => NfseDocument::STATUS_ORGANIZADA,
                'parse_error' => null,
                'net_cents' => $data['iss_cents'] !== null ? $data['amount_cents'] - $data['iss_cents'] : $document->net_cents,
            ])->save();

            $this->linkRevenue($business, $document);

            return $document->refresh();
        });
    }

    /** Liga a nota a um lançamento de faturamento, sem duplicar registro manual igual. */
    private function linkRevenue(Business $business, NfseDocument $document): void
    {
        $date = $document->competence_on ?? $document->issued_on;
        if ($date === null || $document->amount_cents === null) {
            return;
        }

        $receivedOn = CarbonImmutable::parse($date->toDateString());
        $note = trim(($document->service_description ?? __('Serviço prestado'))
            .($document->taker_name ? ' — '.$document->taker_name : ''));

        if ($document->revenue_id !== null) {
            $document->revenue?->update([
                'received_on' => $receivedOn->toDateString(),
                'amount_cents' => $document->amount_cents,
                'invoice_number' => $document->number,
                'customer_document' => $document->taker_document,
                'note' => mb_substr($note, 0, 255),
            ]);

            return;
        }

        $existing = null;
        if ($document->number !== null) {
            $existing = $business->revenues()
                ->where('invoice', RevenueInvoice::ComNota->value)
                ->where('invoice_number', $document->number)
                ->where('amount_cents', $document->amount_cents)
                ->whereYear('received_on', $receivedOn->year)
                ->whereMonth('received_on', $receivedOn->month)
                ->first();
        }

        if ($existing instanceof Revenue) {
            $document->update(['revenue_id' => $existing->id, 'revenue_created' => false]);

            return;
        }

        $revenue = $business->revenues()->create([
            'received_on' => $receivedOn->toDateString(),
            'amount_cents' => $document->amount_cents,
            'activity' => RevenueActivity::Servicos,
            'invoice' => RevenueInvoice::ComNota,
            'invoice_number' => $document->number,
            'customer_document' => $document->taker_document,
            'note' => mb_substr($note, 0, 255),
        ]);

        $document->update(['revenue_id' => $revenue->id, 'revenue_created' => true]);
    }
}
