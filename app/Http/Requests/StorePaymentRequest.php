<?php

namespace App\Http\Requests;

use App\Domain\Obligations\ObligationKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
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
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', 'string', Rule::enum(ObligationKind::class)],
            'competence' => ['required', 'string', 'regex:/^(\d{4}-\d{2}|\d{4})$/'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'amount_cents' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'amount_brl' => ['nullable', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
