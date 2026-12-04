<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\ReminderPreference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PreferencesAndAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_reminder_preferences(): void
    {
        $user = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $user->id]);
        ReminderPreference::factory()->create([
            'business_id' => $business->id,
            'remind_7d' => true,
            'remind_3d' => true,
            'remind_on_day' => true,
        ]);

        $response = $this->actingAs($user)->put(route('preferences.update', $business), [
            'remind_7d' => '1',
            'remind_3d' => '0',
            'remind_on_day' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('reminder_preferences', [
            'business_id' => $business->id,
            'remind_7d' => true,
            'remind_3d' => false,
            'remind_on_day' => true,
        ]);
    }

    public function test_user_cannot_update_other_users_preferences(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $business = Business::factory()->create(['user_id' => $owner->id]);
        ReminderPreference::factory()->create(['business_id' => $business->id]);

        $response = $this->actingAs($other)->put(route('preferences.update', $business), [
            'remind_7d' => '1',
        ]);

        $response->assertForbidden();
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('senha-antiga-10')]);

        $response = $this->actingAs($user)->put(route('account.password'), [
            'current_password' => 'senha-antiga-10',
            'password' => 'senha-nova-12345',
            'password_confirmation' => 'senha-nova-12345',
        ]);

        $response->assertRedirect();
        $user->refresh();
        $this->assertTrue(Hash::check('senha-nova-12345', $user->password));
    }

    public function test_user_can_delete_account_with_password_confirmation(): void
    {
        $user = User::factory()->create(['password' => Hash::make('senha-segura-10')]);
        $business = Business::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->delete(route('account.destroy'), [
            'password' => 'senha-segura-10',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('businesses', ['id' => $business->id]);
    }

    public function test_account_deletion_requires_correct_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('senha-segura-10')]);

        $response = $this->actingAs($user)->from(route('account.show'))->delete(route('account.destroy'), [
            'password' => 'senha-errada-10',
        ]);

        $response->assertRedirect(route('account.show'));
        $response->assertSessionHasErrors('password');
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_user_can_export_data_as_json(): void
    {
        $user = User::factory()->create(['name' => 'Maria']);
        Business::factory()->create(['user_id' => $user->id, 'name' => 'Loja da Maria']);

        $response = $this->actingAs($user)->get(route('account.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/json; charset=UTF-8');
        $response->assertJsonPath('user.name', 'Maria');
        $response->assertJsonPath('businesses.0.name', 'Loja da Maria');
    }
}
