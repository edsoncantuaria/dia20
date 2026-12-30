<?php

namespace App\Http\Requests;

use App\Rules\CpfOrCnpj;
use Illuminate\Foundation\Http\FormRequest;

class CompleteNfseDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['amount' => 'amount_cents', 'iss' => 'iss_cents'] as $field => $centsField) {
            if ($this->filled($field)) {
                $raw = trim((string) $this->input($field));
                $normalized = str_replace(['R$', ' ', '.'], '', $raw);
                $normalized = str_replace(',', '.', $normalized);
                $this->merge([$centsField => is_numeric($normalized) ? (int) round((float) $normalized * 100) : null]);
            }
        }

        foreach (['number', 'taker_name', 'taker_document', 'service_description'] as $field) {
            if ($this->has($field)) {
                $value = trim((string) $this->input($field));
                $this->merge([$field => $value === '' ? null : $value]);
            }
        }

        if ($this->filled('taker_document')) {
            $this->merge(['taker_document' => preg_replace('/\D/', '', (string) $this->input('taker_document'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'number' => ['nullable', 'string', 'max:40'],
            'competence_on' => ['required', 'date'],
            'taker_name' => ['nullable', 'string', 'max:255'],
            'taker_document' => ['nullable', new CpfOrCnpj],
            'service_description' => ['nullable', 'string', 'max:1000'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:100000000'],
            'iss_cents' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'competence_on.required' => __('Informe a competência da nota.'),
            'amount_cents.required' => __('Informe o valor do serviço.'),
            'amount_cents.min' => __('O valor do serviço deve ser maior que zero.'),
        ];
    }

    /**
     * @return array{number: ?string, competence_on: string, taker_name: ?string,
     *     taker_document: ?string, service_description: ?string, amount_cents: int,
     *     iss_cents: ?int}
     */
    public function validatedData(): array
    {
        /** @var array{number: ?string, competence_on: string, taker_name: ?string, taker_document: ?string, service_description: ?string, amount_cents: int, iss_cents: ?int} */
        return [
            'number' => $this->validated('number'),
            'competence_on' => (string) $this->validated('competence_on'),
            'taker_name' => $this->validated('taker_name'),
            'taker_document' => $this->validated('taker_document'),
            'service_description' => $this->validated('service_description'),
            'amount_cents' => (int) $this->validated('amount_cents'),
            'iss_cents' => $this->validated('iss_cents') !== null ? (int) $this->validated('iss_cents') : null,
        ];
    }
}
