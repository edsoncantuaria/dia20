<?php

namespace Database\Factories;

use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Models\Business;
use App\Models\Revenue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Revenue>
 */
class RevenueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $invoice = fake()->randomElement(RevenueInvoice::cases());

        return [
            'business_id' => Business::factory(),
            'received_on' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'amount_cents' => fake()->numberBetween(5000, 300000),
            'activity' => fake()->randomElement(RevenueActivity::cases()),
            'invoice' => $invoice,
            'invoice_number' => $invoice === RevenueInvoice::ComNota ? (string) fake()->numberBetween(1, 9999) : null,
            'customer_document' => null,
            'note' => null,
        ];
    }

    public function comNota(): static
    {
        return $this->state(fn () => [
            'invoice' => RevenueInvoice::ComNota,
            'invoice_number' => (string) fake()->numberBetween(1, 9999),
        ]);
    }

    public function semNota(): static
    {
        return $this->state(fn () => [
            'invoice' => RevenueInvoice::SemNota,
            'invoice_number' => null,
        ]);
    }
}
