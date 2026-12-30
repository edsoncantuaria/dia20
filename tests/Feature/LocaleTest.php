<?php

namespace Tests\Feature;

use App\Mail\ObligationReminderMail;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_is_the_default_locale(): void
    {
        config(['app.locale' => 'en']);
        app()->setLocale('en');

        $this->get(route('login'))->assertSee('Sign in to the account');
    }

    public function test_switching_locale_persists_on_cookie_and_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('locale.update'), ['locale' => 'es'])
            ->assertRedirect()
            ->assertCookie('dia20_locale', 'es');

        $this->assertSame('es', $user->refresh()->locale);
    }

    public function test_unknown_locale_is_rejected(): void
    {
        $this->post(route('locale.update'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }

    public function test_reminder_mail_uses_the_recipient_locale(): void
    {
        $user = User::factory()->create(['locale' => 'es']);
        $business = Business::factory()->create(['user_id' => $user->id]);

        $mail = (new ObligationReminderMail($business, []))->locale($user->preferredLocale());

        $mail->assertHasSubject('Recordatorio de plazo del MEI - Dia 20');
        $mail->assertSeeInHtml('recordatorio de plazo');
    }
}
