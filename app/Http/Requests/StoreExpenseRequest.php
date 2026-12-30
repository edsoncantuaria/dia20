<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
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

        if ($this->has('description')) {
            $this->merge(['description' => trim((string) $this->input('description'))]);
        }

        if ($this->has('category')) {
            $this->merge(['category' => trim((string) $this->input('category'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'spent_on' => ['required', 'date'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:100000000'],
            'amount_brl' => ['nullable', 'string', 'max:30'],
            'category' => ['required', 'string', 'max:40'],
            'description' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount_cents.required' => __('Informe o valor da despesa.'),
            'amount_cents.min' => __('O valor da despesa deve ser maior que zero.'),
            'description.required' => __('Informe a descrição do lançamento.'),
        ];
    }
}
