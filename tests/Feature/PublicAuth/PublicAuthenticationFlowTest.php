<?php

namespace Tests\Feature\PublicAuth;

use App\Models\User;
use App\Notifications\PublicResetPasswordNotification;
use App\Notifications\PublicVerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PublicAuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_public_user_and_sends_a_verification_email(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/public-auth/register', [
            'name' => 'דנה לוי',
            'email' => 'dana@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'persona_type' => 'business',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.user.email', 'dana@example.com')
            ->assertJsonPath('data.user.persona_type', 'business');

        $this->assertDatabaseHas('users', [
            'email' => 'dana@example.com',
            'normalized_email' => 'dana@example.com',
            'role' => 'user',
            'persona_type' => 'business',
            'email_verified_at' => null,
        ]);

        $this->assertDatabaseHas('UserBusiness', [
            'businessName' => 'דנה לוי',
        ]);

        Notification::assertSentTo(
            User::query()->where('email', 'dana@example.com')->firstOrFail(),
            PublicVerifyEmailNotification::class,
        );
    }

    public function test_unverified_users_cannot_log_in_until_the_magic_link_is_used(): void
    {
        $user = User::factory()->business()->unverified()->create([
            'email' => 'pending@example.com',
            'normalized_email' => 'pending@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $this->postJson('/api/v1/public-auth/login', [
            'email' => 'pending@example.com',
            'password' => 'Password123!',
        ])->assertStatus(422);

        $notification = new PublicVerifyEmailNotification;
        $verificationUrl = $notification->verificationUrl($user);

        $this->get($verificationUrl)
            ->assertRedirect(route('platform.messaging.inbox.index'));

        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->get(route('platform.messaging.inbox.index'))
            ->assertOk();
    }

    public function test_password_reset_sends_a_link_and_allows_setting_a_new_password(): void
    {
        Notification::fake();

        $user = User::factory()->delivery()->create([
            'email' => 'reset@example.com',
            'normalized_email' => 'reset@example.com',
        ]);

        $this->postJson('/api/v1/public-auth/forgot-password', [
            'email' => 'reset@example.com',
        ])->assertOk();

        Notification::assertSentTo($user, PublicResetPasswordNotification::class, function (PublicResetPasswordNotification $notification) use (&$resetUrl, $user) {
            $resetUrl = $notification->resetUrl($user);

            return true;
        });

        parse_str((string) parse_url($resetUrl, PHP_URL_QUERY), $query);
        $token = basename((string) parse_url($resetUrl, PHP_URL_PATH));

        $this->postJson('/api/v1/public-auth/reset-password', [
            'email' => $query['email'],
            'token' => $token,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
            ->assertOk()
            ->assertJsonPath('data.redirect', route('platform.auth.login'));

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }
}
