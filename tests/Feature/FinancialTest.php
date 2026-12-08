<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Expense;
use App\Models\Revenue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_financial_page_with_totals(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);

        Revenue::factory()->for($business)->create([
            'received_on' => '2026-05-10',
            'amount_cents' => 500000,
            'note' => 'Serviço maio',
        ]);
        Expense::factory()->for($business)->create([
            'spent_on' => '2026-05-12',
            'amount_cents' => 120000,
            'category' => 'Aluguel',
            'description' => 'Aluguel do espaço',
        ]);

        $response = $this->actingAs($user)->get(route('financial.index', ['business' => $business, 'year' => 2026, 'mes' => 5]));

        $response->assertOk();
        $response->assertSee('O que entrou e o que saiu.');
        $response->assertSee('R$ 5.000,00');
        $response->assertSee('R$ 1.200,00');
        $response->assertSee('R$ 3.800,00');
        $response->assertSee('Aluguel do espaço');
    }

    public function test_owner_can_store_and_delete_expense(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->post(route('expenses.store', $business), [
            'spent_on' => '2026-05-11',
            'amount_brl' => '450,50',
            'category' => 'Materiais',
            'description' => 'Tecido e linhas',
        ]);

        $response->assertRedirect(route('financial.index', ['business' => $business, 'year' => 2026, 'mes' => 5]));
        $this->assertDatabaseHas('expenses', [
            'business_id' => $business->id,
            'spent_on' => '2026-05-11',
            'amount_cents' => 45050,
            'category' => 'Materiais',
            'description' => 'Tecido e linhas',
        ]);

        $expense = Expense::firstOrFail();

        $deleteResponse = $this->actingAs($user)->delete(route('expenses.destroy', [$business, $expense]));
        $deleteResponse->assertRedirect(route('financial.index', ['business' => $business, 'year' => 2026, 'mes' => 5]));
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_owner_can_store_quick_revenue_from_financial_feeding_revenues(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'activity' => 'servicos']);

        $response = $this->actingAs($user)->post(route('financial.revenues.store', $business), [
            'received_on' => '2026-05-09',
            'amount_brl' => '1.250,00',
            'category' => 'Serviços',
            'description' => 'Ajuste sob medida',
        ]);

        $response->assertRedirect(route('financial.index', ['business' => $business, 'year' => 2026, 'mes' => 5]));
        $this->assertDatabaseHas('revenues', [
            'business_id' => $business->id,
            'received_on' => '2026-05-09',
            'amount_cents' => 125000,
            'activity' => 'servicos',
            'note' => 'Ajuste sob medida',
        ]);
    }

    public function test_other_user_cannot_access_or_mutate_financial_data(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);
        $expense = Expense::factory()->for($business)->create(['spent_on' => '2026-05-05']);

        $this->actingAs($other)->get(route('financial.index', ['business' => $business, 'year' => 2026]))->assertForbidden();
        $this->actingAs($other)->post(route('expenses.store', $business), [
            'spent_on' => '2026-05-05',
            'amount_brl' => '100,00',
            'category' => 'Contas',
            'description' => 'Teste',
        ])->assertForbidden();
        $this->actingAs($other)->delete(route('expenses.destroy', [$business, $expense]))->assertForbidden();
    }

    public function test_expense_from_another_business_returns_not_found(): void
    {
        $user = User::factory()->create();
        $businessA = Business::factory()->create(['user_id' => $user->id]);
        $businessB = Business::factory()->create(['user_id' => $user->id]);
        $expense = Expense::factory()->for($businessB)->create(['spent_on' => '2026-05-05']);

        $this->actingAs($user)->delete(route('expenses.destroy', [$businessA, $expense]))->assertNotFound();
    }
}
