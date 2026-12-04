<?php

namespace Database\Factories;

use App\Domain\Obligations\ObligationKind;
use App\Models\Business;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'kind' => ObligationKind::Das,
            'competence' => fake()->year().'-'.str_pad((string) fake()->numberBetween(1, 12), 2, '0', STR_PAD_LEFT),
            'paid_on' => fake()->date(),
            'amount_cents' => fake()->optional()->numberBetween(5000, 20000),
            'note' => fake()->optional()->sentence(),
        ];
    }
}
