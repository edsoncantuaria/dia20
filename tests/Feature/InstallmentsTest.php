<?php

namespace Tests\Feature;

use App\Domain\Obligations\MeiReference;
use App\Domain\Obligations\ObligationKind;
use App\Models\Business;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallmentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 8, 12, 0, 0, 'America/Sao_Paulo'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $business = Business::factory()->create();

        $this->get(route('installments.index'))->assertRedirect(route('login'));
        $this->get(route('installments.show', $business))->assertRedirect(route('login'));
    }

    public function test_user_without_business_is_redirected_to_onboarding(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('installments.index'))
            ->assertRedirect(route('onboarding'));
    }

    public function test_other_user_cannot_view_installments_screen(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)
            ->get(route('installments.show', $business))
            ->assertForbidden();
    }

    public function test_shows_empty_state_when_no_overdue_das_exists(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'opened_at' => '2026-10-01',
            'activity' => 'comercio_industria',
        ]);

        Payment::create([
            'business_id' => $business->id,
            'kind' => ObligationKind::Das,
            'competence' => '2026-10',
            'paid_on' => '2026-11-18',
        ]);

        $response = $this->actingAs($user)->get(route('installments.show', $business));

        $response->assertOk();
        $response->assertSee('Nenhum DAS atrasado registrado.');
        $response->assertSee(MeiReference::PARCELAMENTO_GOV_URL);
    }

    public function test_lists_overdue_das_with_nominal_total_simulator_and_dasn_status(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'opened_at' => '2026-01-10',
            'activity' => 'comercio_industria',
        ]);

        // Paga jan-abr (competências 2026-01 a 2026-04), deixando 6 atrasadas (2026-05 a 2026-10)
        foreach (['2026-01', '2026-02', '2026-03', '2026-04'] as $competence) {
            Payment::create([
                'business_id' => $business->id,
                'kind' => ObligationKind::Das,
                'competence' => $competence,
                'paid_on' => '2026-05-15',
            ]);
        }

        $response = $this->actingAs($user)->get(route('installments.show', $business));

        $response->assertOk();
        $response->assertSee('Parcelamento de DAS em atraso.');
        $response->assertSee('Maio de 2026');
        $response->assertSee('Outubro de 2026');
        $response->assertSee('R$ 492,30');
        $response->assertSee('R$ 54,70');
        $response->assertSee('até 9x');
        $response->assertSee(MeiReference::PARCELAMENTO_GOV_URL);
        $response->assertSee(MeiReference::REGULARIZE_URL);
        $response->assertSee('DASN 2026 ainda não entregue');
    }

    public function test_entry_points_appear_on_year_and_month_views(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create([
            'user_id' => $user->id,
            'opened_at' => '2026-10-01',
            'activity' => 'comercio_industria',
        ]);

        $yearResponse = $this->actingAs($user)->get(route('year.show', ['year' => 2026]));
        $yearResponse->assertOk();
        $yearResponse->assertSee('ver como parcelar');
        $yearResponse->assertSee(route('installments.show', $business));

        $monthResponse = $this->actingAs($user)->get(route('month.show', ['year' => 2026, 'month' => 11]));
        $monthResponse->assertOk();
        $monthResponse->assertSee('Ver como parcelar');
        $monthResponse->assertSee('débito automático');
        $monthResponse->assertSee('10 dias antes do vencimento');
    }
}
