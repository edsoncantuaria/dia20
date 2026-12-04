<?php

namespace Database\Seeders;

use App\Domain\Obligations\Calendar;
use App\Models\Business;
use App\Models\Payment;
use App\Models\ReminderPreference;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'demo@dia20.example'],
            [
                'name' => 'Usuário Demo',
                'password' => Hash::make('senha-demo-1234'),
                'email_verified_at' => now(),
            ]
        );

        $business = Business::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'cnpj' => '11222333000181',
            ],
            [
                'name' => 'Loja da Maria',
                'opened_at' => '2024-01-10',
                'activity' => 'comercio_industria',
            ]
        );

        ReminderPreference::query()->updateOrCreate(
            ['business_id' => $business->id],
            [
                'remind_7d' => true,
                'remind_3d' => true,
                'remind_on_day' => true,
            ]
        );

        $this->seedPayments($business);
    }

    /**
     * Demonstração realista: o histórico até o mês retrasado está pago e o resto fica em aberto.
     */
    private function seedPayments(Business $business): void
    {
        $today = CarbonImmutable::now('America/Sao_Paulo')->startOfDay();
        $limit = $today->startOfMonth()->subMonth();
        $openedAt = CarbonImmutable::parse($business->opened_at->toDateString(), 'America/Sao_Paulo');

        for ($year = $openedAt->year; $year <= $today->year; $year++) {
            foreach (Calendar::forYear($year, $openedAt->toDateTimeImmutable()) as $obligation) {
                $due = CarbonImmutable::instance($obligation->nominalDueDate);
                if ($due->greaterThanOrEqualTo($limit)) {
                    continue;
                }

                Payment::query()->updateOrCreate(
                    [
                        'business_id' => $business->id,
                        'kind' => $obligation->kind->value,
                        'competence' => $obligation->competence,
                    ],
                    [
                        'paid_on' => $due->subDays(2)->toDateString(),
                        'amount_cents' => null,
                        'note' => null,
                    ]
                );
            }
        }
    }
}
