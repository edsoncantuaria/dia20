<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('amount_brl') && ! $this->filled('amount_cents')) {
            $raw = trim((string) $this->input('amount_brl'));
            $normalized = str_replace(['R$', ' ', '.'], '', $raw);
            $normalized = str_replace(',', '.', $normalized);
            $cents = is_numeric($normalized) ? (int) round((float) $normalized * 100) : null;
            $this->merge(['amount_cents' => $cents]);
        }

        foreach (['description', 'client', 'invoice_number'] as $field) {
            if ($this->has($field)) {
                $val = trim((string) $this->input($field));
                $this->merge([$field => $val === '' ? null : $val]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:180'],
            'client' => ['nullable', 'string', 'max:70'],
            'invoice_number' => ['nullable', 'string', 'max:40'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:100000000'],
            'amount_brl' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => __('Informe a descrição do serviço.'),
            'amount_cents.required' => __('Informe o valor da nota.'),
            'amount_cents.min' => __('O valor da nota deve ser maior que zero.'),
        ];
    }
}
