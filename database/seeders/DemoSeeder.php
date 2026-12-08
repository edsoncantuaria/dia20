<?php

namespace Database\Seeders;

use App\Domain\Obligations\Calendar;
use App\Domain\Revenue\RevenueActivity;
use App\Domain\Revenue\RevenueInvoice;
use App\Models\Business;
use App\Models\Expense;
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
                'remind_7d' => false,
                'remind_3d' => true,
                'remind_on_day' => true,
                'remind_dasn' => true,
                'has_employee' => false,
                'remind_esocial' => true,
            ]
        );

        $this->seedPayments($business);
        $this->seedRevenues($business);
        $this->seedExpenses($business);
    }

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

    private function seedRevenues(Business $business): void
    {
        $today = CarbonImmutable::now('America/Sao_Paulo');
        $year = (int) $today->format('Y');

        // Ano corrente: R$ 24.000,00 (abaixo de 80% de R$ 81.000,00)
        $entries = [
            ['month' => 1, 'day' => 8, 'amount_cents' => 320000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '001', 'note' => 'Vendas de janeiro'],
            ['month' => 2, 'day' => 10, 'amount_cents' => 280000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::SemNota, 'invoice_number' => null, 'note' => 'Vendas no balcão'],
            ['month' => 3, 'day' => 12, 'amount_cents' => 450000, 'activity' => RevenueActivity::Servicos, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '002', 'note' => 'Serviço de consultoria'],
            ['month' => 4, 'day' => 5, 'amount_cents' => 390000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '003', 'note' => 'Encomenda de abril'],
            ['month' => 5, 'day' => 15, 'amount_cents' => 510000, 'activity' => RevenueActivity::Servicos, 'invoice' => RevenueInvoice::SemNota, 'invoice_number' => null, 'note' => 'Atendimento avulso'],
            ['month' => 6, 'day' => 7, 'amount_cents' => 450000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '004', 'note' => 'Pedidos de junho'],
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

        // Ano anterior (para resumo da DASN e simulação de IRPF): R$ 52.300,00
        $prevYear = $year - 1;
        $prevEntries = [
            ['month' => 3, 'day' => 15, 'amount_cents' => 1850000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '2025-01', 'note' => 'Vendas 1º trimestre'],
            ['month' => 7, 'day' => 15, 'amount_cents' => 1680000, 'activity' => RevenueActivity::ComercioIndustria, 'invoice' => RevenueInvoice::SemNota, 'invoice_number' => null, 'note' => 'Vendas 2º trimestre'],
            ['month' => 11, 'day' => 15, 'amount_cents' => 1700000, 'activity' => RevenueActivity::Servicos, 'invoice' => RevenueInvoice::ComNota, 'invoice_number' => '2025-02', 'note' => 'Serviços 2º semestre'],
        ];

        foreach ($prevEntries as $entry) {
            $date = CarbonImmutable::create($prevYear, $entry['month'], $entry['day'], 0, 0, 0, 'America/Sao_Paulo');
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

    private function seedExpenses(Business $business): void
    {
        $today = CarbonImmutable::now('America/Sao_Paulo');
        $year = (int) $today->format('Y');
        $prevYear = $year - 1;

        $expenses = [
            ['date' => sprintf('%04d-05-05', $year), 'amount_cents' => 80000, 'category' => 'Aluguel', 'description' => 'Aluguel do espaço'],
            ['date' => sprintf('%04d-05-08', $year), 'amount_cents' => 65000, 'category' => 'Materiais', 'description' => 'Reposição de estoque'],
            ['date' => sprintf('%04d-05-12', $year), 'amount_cents' => 18000, 'category' => 'Contas', 'description' => 'Internet e telefone'],
            ['date' => sprintf('%04d-12-02', $year), 'amount_cents' => 80000, 'category' => 'Aluguel', 'description' => 'Aluguel do espaço'],
            ['date' => sprintf('%04d-12-05', $year), 'amount_cents' => 42000, 'category' => 'Materiais', 'description' => 'Embalagens e insumos'],
            ['date' => sprintf('%04d-06-15', $prevYear), 'amount_cents' => 1200000, 'category' => 'Materiais', 'description' => 'Despesas comprovadas do ano'],
        ];

        foreach ($expenses as $item) {
            $d = CarbonImmutable::parse($item['date'], 'America/Sao_Paulo');
            if ($d->greaterThan($today->endOfMonth())) {
                continue;
            }

            Expense::query()->updateOrCreate(
                [
                    'business_id' => $business->id,
                    'spent_on' => $d->toDateString(),
                    'description' => $item['description'],
                ],
                [
                    'amount_cents' => $item['amount_cents'],
                    'category' => $item['category'],
                ]
            );
        }
    }
}
