<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'spent_on' => now('America/Sao_Paulo')->toDateString(),
            'amount_cents' => fake()->numberBetween(5000, 150000),
            'category' => fake()->randomElement(['Materiais', 'Aluguel', 'Contas', 'Transporte']),
            'description' => fake()->sentence(3),
        ];
    }
}
