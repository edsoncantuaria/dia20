<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Cpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail(__('O CPF informado é inválido.'));

            return;
        }

        $digits = preg_replace('/\D/', '', (string) $value);

        if ($digits === null || strlen($digits) !== 11) {
            $fail(__('O CPF informado é inválido.'));

            return;
        }

        if (preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            $fail(__('O CPF informado é inválido.'));

            return;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $digits[$i] * (($t + 1) - $i);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $digits[$t] !== $digit) {
                $fail(__('O CPF informado é inválido.'));

                return;
            }
        }
    }

    public static function isValid(string $value): bool
    {
        $digits = preg_replace('/\D/', '', $value);

        if ($digits === null || strlen($digits) !== 11) {
            return false;
        }

        if (preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            return false;
        }

        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $digits[$i] * (($t + 1) - $i);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $digits[$t] !== $digit) {
                return false;
            }
        }

        return true;
    }

    public static function normalize(string $value): string
    {
        return preg_replace('/\D/', '', $value) ?? '';
    }
}
