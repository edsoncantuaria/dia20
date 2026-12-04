<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'cnpj' => self::generateCnpj(),
            'opened_at' => fake()->dateTimeBetween('-5 years', '-1 month')->format('Y-m-d'),
            'activity' => fake()->randomElement(['comercio_industria', 'servicos', 'ambos']),
        ];
    }

    public static function generateCnpj(): string
    {
        $n = [];
        for ($i = 0; $i < 12; $i++) {
            $n[$i] = random_int(0, 9);
        }
        // Avoid all-same sequences
        if (count(array_unique($n)) === 1) {
            $n[0] = ($n[0] + 1) % 10;
        }

        $weights1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += $n[$i] * $weights1[$i];
        }
        $r = $sum % 11;
        $n[12] = $r < 2 ? 0 : 11 - $r;

        $weights2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
        $sum = 0;
        for ($i = 0; $i < 13; $i++) {
            $sum += $n[$i] * $weights2[$i];
        }
        $r = $sum % 11;
        $n[13] = $r < 2 ? 0 : 11 - $r;

        return implode('', $n);
    }
}
