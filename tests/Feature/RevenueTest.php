<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Revenue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevenueTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_store_revenue(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);

        $response = $this->actingAs($user)->post(route('revenues.store', $business), [
            'received_on' => '2026-05-10',
            'amount_brl' => 'R$ 1.500,00',
            'activity' => 'comercio_industria',
            'invoice' => 'com_nota',
            'invoice_number' => '123',
            'customer_document' => '529.982.247-25',
            'note' => 'Venda',
        ]);

        $response->assertRedirect(route('revenues.index', ['business' => $business, 'year' => 2026]));
        $this->assertDatabaseHas('revenues', [
            'business_id' => $business->id,
            'received_on' => '2026-05-10',
            'amount_cents' => 150000,
            'activity' => 'comercio_industria',
            'invoice' => 'com_nota',
            'invoice_number' => '123',
            'customer_document' => '52998224725',
            'note' => 'Venda',
        ]);
    }

    public function test_store_rejects_invalid_amount_and_document(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->from(route('revenues.index', ['business' => $business, 'year' => 2026]))->post(route('revenues.store', $business), [
            'received_on' => '2026-05-10',
            'amount_brl' => 'R$ 0,00',
            'activity' => 'servicos',
            'invoice' => 'sem_nota',
            'customer_document' => '12345678900',
        ]);

        $response->assertRedirect(route('revenues.index', ['business' => $business, 'year' => 2026]));
        $response->assertSessionHasErrors(['amount_cents', 'customer_document']);
        $this->assertDatabaseCount('revenues', 0);
    }

    public function test_owner_can_delete_revenue(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        $revenue = Revenue::factory()->for($business)->create(['received_on' => '2026-03-01', 'amount_cents' => 10000]);

        $response = $this->actingAs($user)->delete(route('revenues.destroy', ['business' => $business, 'revenue' => $revenue]));

        $response->assertRedirect(route('revenues.index', ['business' => $business, 'year' => 2026]));
        $this->assertDatabaseMissing('revenues', ['id' => $revenue->id]);
    }

    public function test_other_user_cannot_view_revenues_index(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($other)->get(route('revenues.index', ['business' => $business, 'year' => 2026]));

        $response->assertForbidden();
    }

    public function test_other_user_cannot_store_revenue_on_someone_elses_business(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($other)->post(route('revenues.store', $business), [
            'received_on' => '2026-05-10',
            'amount_brl' => 'R$ 100,00',
            'activity' => 'servicos',
            'invoice' => 'sem_nota',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('revenues', 0);
    }

    public function test_other_user_cannot_delete_someone_elses_revenue(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);
        $revenue = Revenue::factory()->for($business)->create(['received_on' => '2026-03-01']);

        $response = $this->actingAs($other)->delete(route('revenues.destroy', ['business' => $business, 'revenue' => $revenue]));

        $response->assertForbidden();
        $this->assertDatabaseHas('revenues', ['id' => $revenue->id]);
    }

    public function test_user_cannot_delete_revenue_from_other_business(): void
    {
        $user = User::factory()->create();
        $businessA = Business::factory()->create(['user_id' => $user->id]);
        $businessB = Business::factory()->create(['user_id' => $user->id]);
        $revenue = Revenue::factory()->for($businessB)->create(['received_on' => '2026-03-01']);

        $response = $this->actingAs($user)->delete(route('revenues.destroy', ['business' => $businessA, 'revenue' => $revenue]));

        $response->assertNotFound();
        $this->assertDatabaseHas('revenues', ['id' => $revenue->id]);
    }

    public function test_index_shows_summary_and_band(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);
        Revenue::factory()->for($business)->create([
            'received_on' => '2026-01-10',
            'amount_cents' => 6_480_000, // exactly 80%
            'activity' => 'comercio_industria',
            'invoice' => 'com_nota',
        ]);

        $response = $this->actingAs($user)->get(route('revenues.index', ['business' => $business, 'year' => 2026]));

        $response->assertOk();
        $response->assertSee('Faturamento de 2026');
        $response->assertSee('R$ 64.800,00');
        $response->assertSee('R$ 81.000,00');
        $response->assertSee('Atenção ao limite');
        $response->assertSee('Valor para a DASN-SIMEI');
    }

    public function test_index_marks_proportional_limit_for_opening_year(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2026-10-15']);

        $response = $this->actingAs($user)->get(route('revenues.index', ['business' => $business, 'year' => 2026]));

        $response->assertOk();
        $response->assertSee('R$ 20.250,00');
        $response->assertSee('proporcional');
    }

    public function test_csv_exports_monthly_totals(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);
        Revenue::factory()->for($business)->create([
            'received_on' => '2026-02-10',
            'amount_cents' => 150000,
            'activity' => 'comercio_industria',
            'invoice' => 'com_nota',
        ]);
        Revenue::factory()->for($business)->create([
            'received_on' => '2026-02-20',
            'amount_cents' => 50000,
            'activity' => 'servicos',
            'invoice' => 'sem_nota',
        ]);

        $response = $this->actingAs($user)->get(route('revenues.csv', ['business' => $business, 'year' => 2026]));

        $response->assertOk();
        $response->assertDownload('faturamento-2026.csv');
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Relatório mensal de receitas brutas - 2026', $content);
        $this->assertStringContainsString('Fevereiro;1.500,00;0,00;0,00;500,00;2.000,00', $content);
        $this->assertStringContainsString('"Total do ano";1.500,00;0,00;0,00;500,00;2.000,00', $content);
    }

    public function test_csv_forbids_other_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($other)->get(route('revenues.csv', ['business' => $business, 'year' => 2026]));

        $response->assertForbidden();
    }
}
