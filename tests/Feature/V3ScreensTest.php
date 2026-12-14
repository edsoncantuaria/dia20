<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Expense;
use App\Models\Revenue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V3ScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_dasn_screen_renders_with_strict_may_31_rule(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-15']);
        Revenue::factory()->for($business)->create([
            'received_on' => '2025-06-15',
            'amount_cents' => 5230000,
        ]);

        $response = $this->actingAs($user)->get(route('dasn.show', ['business' => $business, 'year' => 2026]));

        $response->assertOk();
        $response->assertSee('A declaração anual, sem correria.');
        $response->assertSee('R$ 52.300,00');
        $response->assertSee('31 de maio');
        $response->assertDontSee('1º de junho');
        $response->assertDontSee('1o de junho');
    }

    public function test_invoices_screen_lists_and_stores_nfse(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'activity' => 'servicos']);

        $store = $this->actingAs($user)->post(route('invoices.store', $business), [
            'issued_on' => '2026-05-10',
            'description' => 'Consultoria visual',
            'client' => 'A. Souza',
            'amount_brl' => '1.800,00',
        ]);

        $store->assertRedirect(route('invoices.index', ['business' => $business, 'ano' => 2026, 'mes' => 5]));
        $this->assertDatabaseHas('revenues', [
            'business_id' => $business->id,
            'invoice' => 'com_nota',
            'amount_cents' => 180000,
        ]);

        $index = $this->actingAs($user)->get(route('invoices.index', ['business' => $business, 'ano' => 2026, 'mes' => 5]));
        $index->assertOk();
        $index->assertSee('Notas fiscais, organizadas.');
        $index->assertSee('Consultoria visual');
        $index->assertSee('R$ 1.800,00');
    }

    public function test_documents_screen_renders_for_owner_and_forbids_others(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id, 'name' => 'Ateliê da Maria', 'cnpj' => '11222333000181']);

        $response = $this->actingAs($owner)->get(route('documents.index', $business));
        $response->assertOk();
        $response->assertSee('Os papéis do MEI, num só lugar.');
        $response->assertSee('11.222.333/0001-81');

        $this->actingAs($other)->get(route('documents.index', $business))->assertForbidden();
    }

    public function test_reports_screen_and_pdf_downloads_return_valid_pdf_binaries(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);
        Revenue::factory()->for($business)->create(['received_on' => '2026-05-10', 'amount_cents' => 300000]);
        Revenue::factory()->for($business)->create(['received_on' => '2025-05-10', 'amount_cents' => 5230000]);

        $this->actingAs($user)->get(route('reports.index', $business))
            ->assertOk()
            ->assertSee('Os números, prontos pro contador.');

        $monthly = $this->actingAs($user)->get(route('reports.monthly.pdf', ['business' => $business, 'year' => 2026, 'month' => 5]));
        $monthly->assertOk();
        $monthly->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $monthly->getContent());

        $category = $this->actingAs($user)->get(route('reports.category.pdf', ['business' => $business, 'year' => 2026]));
        $category->assertOk();
        $category->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $category->getContent());

        $dasn = $this->actingAs($user)->get(route('reports.dasn.pdf', ['business' => $business, 'year' => 2026]));
        $dasn->assertOk();
        $dasn->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $dasn->getContent());
        $this->assertStringNotContainsString('1 de junho', (string) $dasn->getContent());
    }

    public function test_simulator_is_publicly_accessible(): void
    {
        $response = $this->get(route('simulator.show'));

        $response->assertOk();
        $response->assertSee('Quanto custa um crédito.');
        $response->assertSee('1,89% ao mês');
    }

    public function test_tax_screen_renders_irpf_simulation_with_two_may_deadlines(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'activity' => 'servicos']);
        Revenue::factory()->for($business)->create(['received_on' => '2025-04-10', 'amount_cents' => 5230000]);
        Expense::factory()->for($business)->create(['spent_on' => '2025-04-12', 'amount_cents' => 1200000]);

        $response = $this->actingAs($user)->get(route('tax.show', ['business' => $business, 'year' => 2026]));

        $response->assertOk();
        $response->assertSee('O MEI também declara IRPF.');
        $response->assertSee('35.584,00');
        $response->assertSee('29 de maio de 2026');
        $response->assertSee('31 mai');
        $response->assertDontSee('1º de junho');
    }

    public function test_owner_can_update_business_details_and_dasn_employee_preferences(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'name' => 'Antigo Nome', 'activity' => 'comercio_industria']);

        $this->actingAs($user)->put(route('businesses.update', $business), [
            'name' => 'Ateliê Novo',
            'opened_at' => '2024-02-01',
            'activity' => 'servicos',
        ])->assertRedirect();

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'name' => 'Ateliê Novo',
            'activity' => 'servicos',
        ]);

        $this->actingAs($user)->put(route('preferences.update', $business), [
            'remind_dasn' => '0',
            'has_employee' => '1',
            'remind_esocial' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('reminder_preferences', [
            'business_id' => $business->id,
            'remind_dasn' => false,
            'has_employee' => true,
            'remind_esocial' => true,
        ]);
    }

    public function test_owner_can_sync_monthly_revenue_totals(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);

        $response = $this->actingAs($user)->post(route('revenues.monthly.sync', ['business' => $business, 'year' => 2026]), [
            'months' => [
                1 => '4.800,00',
                2 => '5.200,00',
            ],
        ]);

        $response->assertRedirect(route('revenues.index', ['business' => $business, 'year' => 2026]));
        $this->assertSame(1000000, (int) $business->revenues()->whereYear('received_on', 2026)->sum('amount_cents'));
    }
}
