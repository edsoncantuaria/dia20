<?php

namespace Tests\Feature;

use App\Domain\Obligations\ObligationKind;
use App\Models\Business;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_ics_export_is_valid_and_contains_events(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01', 'name' => 'Loja da Maria']);

        $response = $this->actingAs($user)->get(route('export.ics', ['business' => $business, 'year' => 2026]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/calendar; charset=UTF-8');

        $body = $response->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $body);
        $this->assertStringContainsString('END:VCALENDAR', $body);
        $this->assertStringContainsString('BEGIN:VEVENT', $body);
        $this->assertStringContainsString('UID:dia20-'.$business->id.'-das-2026-01@dia20', $body);
        $this->assertStringContainsString('UID:dia20-'.$business->id.'-dasn-2025@dia20', $body);
        $this->assertStringContainsString('SUMMARY:DAS-MEI', $body);
        $this->assertStringContainsString('SUMMARY:DASN-SIMEI', $body);
        $this->assertSame(13, substr_count($body, 'BEGIN:VEVENT'));
    }

    public function test_ics_uid_is_stable(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);

        $body1 = $this->actingAs($user)->get(route('export.ics', ['business' => $business, 'year' => 2026]))->getContent();
        $body2 = $this->actingAs($user)->get(route('export.ics', ['business' => $business, 'year' => 2026]))->getContent();

        preg_match_all('/UID:(.+)/', $body1, $m1);
        preg_match_all('/UID:(.+)/', $body2, $m2);
        $this->assertSame($m1[1], $m2[1]);
    }

    public function test_csv_export_has_bom_and_semicolon(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);

        Payment::factory()->create([
            'business_id' => $business->id,
            'kind' => ObligationKind::Das,
            'competence' => '2026-04',
            'paid_on' => '2026-05-20',
            'amount_cents' => 7550,
            'note' => 'Pago',
        ]);

        $response = $this->actingAs($user)->get(route('export.csv', ['business' => $business, 'year' => 2026]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Tipo;Compet', $content);
        $this->assertStringContainsString('Vencimento nominal', $content);
        $this->assertStringContainsString('DAS-MEI;2026-04', $content);
        $this->assertStringContainsString(';Sim;', $content);
        $this->assertStringContainsString(';7550;', $content);
    }

    public function test_user_cannot_export_other_users_business(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id, 'opened_at' => '2024-01-01']);

        $this->actingAs($other)->get(route('export.ics', ['business' => $business, 'year' => 2026]))->assertForbidden();
        $this->actingAs($other)->get(route('export.csv', ['business' => $business, 'year' => 2026]))->assertForbidden();
    }
}
