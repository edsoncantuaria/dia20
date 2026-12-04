<?php

namespace Database\Seeders;

use App\Domain\Obligations\Calendar;
use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Models\Business;
use App\Models\Payment;
use App\Models\ReminderPreference;
use App\Models\Revenue;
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
        $this->seedRevenues($business);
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

    /**
     * Receitas fictícias do ano corrente: abaixo de 80% do limite, sem faixa de atenção.
     */
    private function seedRevenues(Business $business): void
    {
        $today = CarbonImmutable::now('America/Sao_Paulo');
        $year = (int) $today->format('Y');

        // Mantém o total em ~R$ 24.000 (bem abaixo de 80% de R$ 81.000).
        $entries = [
            ['month' => 1, 'day' => 8, 'amount_cents' => 320000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '001', 'note' => 'Vendas de janeiro'],
            ['month' => 2, 'day' => 10, 'amount_cents' => 280000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::SemNota, 'invoice_number' => null, 'note' => null],
            ['month' => 3, 'day' => 12, 'amount_cents' => 450000, 'activity' => RevenueActivity::Servicos, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '002', 'note' => 'Serviço de consultoria'],
            ['month' => 4, 'day' => 5, 'amount_cents' => 390000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '003', 'note' => null],
            ['month' => 5, 'day' => 15, 'amount_cents' => 510000, 'activity' => RevenueActivity::Servicos, 'invoice' => RevenueInvoice::SemNota, 'invoice_number' => null, 'note' => 'Atendimento avulso'],
            ['month' => 6, 'day' => 7, 'amount_cents' => 450000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '004', 'note' => null],
        ];

        foreach ($entries as $entry) {
            $date = CarbonImmutable::create($year, $entry['month'], $entry['day'], 0, 0, 0, 'America/Sao_Paulo');
            if ($date->greaterThan($today->endOfMonth())) {
                continue;
            }

            Revenue::query()->updateOrCreate(
                [
                    'business_id' => $business->id,
                    'received_on' => $date->toDateString(),
                    'amount_cents' => $entry['amount_cents'],
                    'activity' => $entry['activity']->value,
                    'invoice' => $entry['invoice']->value,
                ],
                [
                    'invoice_number' => $entry['invoice_number'],
                    'customer_document' => null,
                    'note' => $entry['note'],
                ]
            );
        }
    }
}
