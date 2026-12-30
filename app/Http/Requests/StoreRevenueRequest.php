<?php

namespace App\Http\Requests;

use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Rules\CpfOrCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRevenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('amount_brl') && ! $this->filled('amount_cents')) {
            $digits = preg_replace('/\D/', '', (string) $this->input('amount_brl')) ?? '';
            $this->merge([
                'amount_cents' => $digits === '' ? null : (int) $digits,
            ]);
        }

        if ($this->has('amount_cents') && $this->input('amount_cents') === '') {
            $this->merge(['amount_cents' => null]);
        }

        if ($this->filled('customer_document')) {
            $this->merge([
                'customer_document' => preg_replace('/\D/', '', (string) $this->input('customer_document')) ?? '',
            ]);
        }

        if ($this->has('invoice_number')) {
            $invoiceNumber = trim((string) $this->input('invoice_number'));
            $this->merge(['invoice_number' => $invoiceNumber === '' ? null : $invoiceNumber]);
        }

        if ($this->has('note')) {
            $note = trim((string) $this->input('note'));
            $this->merge(['note' => $note === '' ? null : $note]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:100000000'],
            'amount_brl' => ['nullable', 'string', 'max:30'],
            'activity' => ['required', 'string', Rule::enum(RevenueActivity::class)],
            'invoice' => ['required', 'string', Rule::enum(RevenueInvoice::class)],
            'invoice_number' => ['nullable', 'string', 'max:40'],
            'customer_document' => ['nullable', 'string', 'max:18', new CpfOrCnpj],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount_cents.required' => __('Informe o valor da receita.'),
            'amount_cents.min' => __('O valor da receita deve ser maior que zero.'),
        ];
    }
}
