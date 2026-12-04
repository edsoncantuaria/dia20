<?php

namespace Tests\Feature;

use App\Domain\Obligations\ObligationKind;
use App\Mail\ObligationReminderMail;
use App\Models\Business;
use App\Models\Payment;
use App\Models\ReminderPreference;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SendRemindersCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_it_sends_reminder_7_days_before_due_date(): void
    {
        Mail::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-05-13 08:00:00', 'America/Sao_Paulo'));

        $user = User::factory()->create(['email' => 'maria@example.com']);
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);
        ReminderPreference::factory()->create([
            'business_id' => $business->id,
            'remind_7d' => true,
            'remind_3d' => false,
            'remind_on_day' => false,
        ]);

        $this->artisan('dia20:lembretes')->assertExitCode(0);

        Mail::assertSent(ObligationReminderMail::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email)
                && count($mail->items) === 1
                && $mail->items[0]['days'] === 7
                && $mail->items[0]['obligation']->competence === '2026-04';
        });

        $this->assertDatabaseHas('reminder_logs', [
            'business_id' => $business->id,
            'kind' => 'das',
            'competence' => '2026-04',
            'channel' => 'email',
            'sent_on' => '2026-05-13',
        ]);
    }

    public function test_it_does_not_duplicate_on_same_day(): void
    {
        Mail::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-05-13 08:00:00', 'America/Sao_Paulo'));

        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);
        ReminderPreference::factory()->create([
            'business_id' => $business->id,
            'remind_7d' => true,
            'remind_3d' => true,
            'remind_on_day' => true,
        ]);

        $this->artisan('dia20:lembretes')->assertExitCode(0);
        $this->artisan('dia20:lembretes')->assertExitCode(0);

        Mail::assertSent(ObligationReminderMail::class, 1);
        $this->assertDatabaseCount('reminder_logs', 1);
    }

    public function test_it_does_not_send_when_preference_disabled(): void
    {
        Mail::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-05-13 08:00:00', 'America/Sao_Paulo'));

        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);
        ReminderPreference::factory()->create([
            'business_id' => $business->id,
            'remind_7d' => false,
            'remind_3d' => false,
            'remind_on_day' => false,
        ]);

        $this->artisan('dia20:lembretes')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_it_does_not_send_for_paid_obligation(): void
    {
        Mail::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-05-13 08:00:00', 'America/Sao_Paulo'));

        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);
        ReminderPreference::factory()->create([
            'business_id' => $business->id,
            'remind_7d' => true,
            'remind_3d' => true,
            'remind_on_day' => true,
        ]);
        Payment::factory()->create([
            'business_id' => $business->id,
            'kind' => ObligationKind::Das,
            'competence' => '2026-04',
            'paid_on' => '2026-05-10',
        ]);

        $this->artisan('dia20:lembretes')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_it_sends_on_due_day_when_enabled(): void
    {
        Mail::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-05-20 08:00:00', 'America/Sao_Paulo'));

        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id, 'opened_at' => '2024-01-01']);
        ReminderPreference::factory()->create([
            'business_id' => $business->id,
            'remind_7d' => false,
            'remind_3d' => false,
            'remind_on_day' => true,
        ]);

        $this->artisan('dia20:lembretes')->assertExitCode(0);

        Mail::assertSent(ObligationReminderMail::class, function ($mail) {
            return count($mail->items) === 1 && $mail->items[0]['days'] === 0;
        });
    }
}
