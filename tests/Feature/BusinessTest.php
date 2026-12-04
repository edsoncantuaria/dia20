<?php

namespace Tests\Feature;

use App\Domain\Obligations\ObligationKind;
use App\Models\Business;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_complete_onboarding(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/onboarding', [
            'name' => 'Loja da Maria',
            'cnpj' => '11.222.333/0001-81',
            'opened_at' => '2024-01-10',
            'activity' => 'comercio_industria',
        ]);

        $response->assertRedirect(route('year.show', ['year' => now()->year]));
        $this->assertDatabaseHas('businesses', [
            'user_id' => $user->id,
            'cnpj' => '11222333000181',
            'name' => 'Loja da Maria',
        ]);
        $business = Business::first();
        $this->assertNotNull($business);
        $this->assertDatabaseHas('reminder_preferences', ['business_id' => $business->id]);
    }

    public function test_onboarding_rejects_invalid_cnpj(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->from('/onboarding')->post('/onboarding', [
            'name' => 'Loja',
            'cnpj' => '11.111.111/1111-11',
            'opened_at' => '2024-01-10',
            'activity' => 'servicos',
        ]);

        $response->assertRedirect('/onboarding');
        $response->assertSessionHasErrors('cnpj');
        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_cnpj_must_be_unique_per_user(): void
    {
        $user = User::factory()->create();
        Business::factory()->create(['user_id' => $user->id, 'cnpj' => '11222333000181']);

        $response = $this->actingAs($user)->from('/onboarding')->post('/onboarding', [
            'name' => 'Outra',
            'cnpj' => '11.222.333/0001-81',
            'opened_at' => '2024-01-10',
            'activity' => 'servicos',
        ]);

        $response->assertRedirect('/onboarding');
        $response->assertSessionHasErrors('cnpj');
    }

    public function test_user_sees_only_own_business_data(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id, 'name' => 'MEI do Dono']);

        $response = $this->actingAs($other)->get(route('year.show', ['year' => 2026]));

        // other user has no business -> redirected to onboarding
        $response->assertRedirect(route('onboarding'));
    }

    public function test_year_page_renders_for_owner(): void
    {
        $user = User::factory()->create();
        Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01', 'name' => 'Loja da Maria']);

        $response = $this->actingAs($user)->get(route('year.show', ['year' => 2026]));

        $response->assertOk();
        $response->assertSee('Ano 2026');
        $response->assertSee('Loja da Maria');
    }

    public function test_month_page_renders(): void
    {
        $user = User::factory()->create();
        Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);

        $response = $this->actingAs($user)->get(route('month.show', ['year' => 2026, 'month' => 5]));

        $response->assertOk();
        $response->assertSee('Maio');
        $response->assertSee('DASN-SIMEI');
        $response->assertSee('DAS-MEI');
    }

    public function test_user_can_mark_payment_and_undo(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);

        $response = $this->actingAs($user)->post(route('payments.store', $business), [
            'kind' => 'das',
            'competence' => '2026-04',
            'paid_on' => '2026-05-20',
            'amount_cents' => 7550,
            'note' => 'Pago no app',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('payments', [
            'business_id' => $business->id,
            'kind' => 'das',
            'competence' => '2026-04',
            'amount_cents' => 7550,
        ]);

        $payment = Payment::first();
        $response2 = $this->actingAs($user)->delete(route('payments.destroy', [$business, $payment]));
        $response2->assertRedirect();
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
    }

    public function test_user_cannot_mark_payment_for_other_business(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id, 'opened_at' => '2024-01-01']);

        $response = $this->actingAs($other)->post(route('payments.store', $business), [
            'kind' => 'das',
            'competence' => '2026-04',
            'paid_on' => '2026-05-20',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_user_cannot_delete_other_users_payment(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id, 'opened_at' => '2024-01-01']);
        $payment = Payment::factory()->create([
            'business_id' => $business->id,
            'kind' => ObligationKind::Das,
            'competence' => '2026-04',
        ]);

        $response = $this->actingAs($other)->delete(route('payments.destroy', [$business, $payment]));

        $response->assertForbidden();
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
    }

    public function test_payment_rejects_invalid_obligation_for_business(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2026-06-01']);

        // competence 2026-02 is before opening (opened in June)
        $response = $this->actingAs($user)->post(route('payments.store', $business), [
            'kind' => 'das',
            'competence' => '2026-02',
            'paid_on' => '2026-03-20',
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('payments', 0);
    }
}
