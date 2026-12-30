<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Cnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail(__('O campo :attribute não é um CNPJ válido.'));

            return;
        }

        $digits = preg_replace('/\D/', '', (string) $value) ?? '';

        if (strlen($digits) !== 14) {
            $fail(__('O campo :attribute não é um CNPJ válido.'));

            return;
        }

        if (preg_match('/^(\d)\1{13}$/', $digits) === 1) {
            $fail(__('O campo :attribute não é um CNPJ válido.'));

            return;
        }

        if (! self::checkDigits($digits)) {
            $fail(__('O campo :attribute não é um CNPJ válido.'));
        }
    }

    public static function isValid(string $value): bool
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (strlen($digits) !== 14) {
            return false;
        }

        if (preg_match('/^(\d)\1{13}$/', $digits) === 1) {
            return false;
        }

        return self::checkDigits($digits);
    }

    public static function normalize(string $value): string
    {
        return preg_replace('/\D/', '', $value) ?? '';
    }

    public static function format(string $value): string
    {
        $digits = self::normalize($value);
        if (strlen($digits) !== 14) {
            return $value;
        }

        return substr($digits, 0, 2).'.'.substr($digits, 2, 3).'.'.substr($digits, 5, 3).'/'.substr($digits, 8, 4).'-'.substr($digits, 12, 2);
    }

    private static function checkDigits(string $digits): bool
    {
        $numbers = array_map(intval(...), str_split($digits));

        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += $numbers[$i] * $weights1[$i];
        }
        $remainder = $sum % 11;
        $digit1 = $remainder < 2 ? 0 : 11 - $remainder;

        if ($numbers[12] !== $digit1) {
            return false;
        }

        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += $numbers[$i] * $weights2[$i];
        }
        $remainder = $sum % 11;
        $digit2 = $remainder < 2 ? 0 : 11 - $remainder;

        return $numbers[13] === $digit2;
    }
}
