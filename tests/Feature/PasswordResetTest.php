<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\PasswordResetController;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
            'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        ]);
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'action' => 'forgot_password',
                'hostname' => parse_url((string) config('app.url'), PHP_URL_HOST),
            ], 200),
        ]);
    }

    public function test_forgot_password_page_renders_and_login_has_link(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Lupa Password?');

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Lupa Password?');
    }

    public function test_forgot_password_sends_reset_email_and_does_not_enumerate_accounts(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'registered@example.test']);

        $resExisting = $this->postJson('/api/forgot-password', [
            'email' => 'registered@example.test',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertOk();

        $resUnknown = $this->postJson('/api/forgot-password', [
            'email' => 'unknown@example.test',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertOk();

        // Exact same generic anti-enumeration message
        $this->assertSame(PasswordResetController::GENERIC_RESET_LINK_MESSAGE, $resExisting->json('message'));
        $this->assertSame($resExisting->json('message'), $resUnknown->json('message'));

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        Notification::assertCount(1);
    }

    public function test_user_can_reset_password_with_valid_token_and_old_tokens_are_revoked(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.test',
            'password' => Hash::make('OldPass123'),
        ]);
        $oldToken = $user->createToken('old-device')->plainTextToken;
        $resetToken = Password::broker()->createToken($user);

        $this->get('/reset-password/'.$resetToken.'?email=reset@example.test')
            ->assertOk()
            ->assertSee('Buat Password Baru');

        $this->postJson('/api/reset-password', [
            'token' => $resetToken,
            'email' => 'reset@example.test',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPass123', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Old Sanctum token must no longer authenticate
        $this->withToken($oldToken)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_reset_password_rejects_invalid_token_and_mismatched_confirmation(): void
    {
        $user = User::factory()->create(['email' => 'badreset@example.test']);

        $this->postJson('/api/reset-password', [
            'token' => 'invalid-token',
            'email' => 'badreset@example.test',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertUnprocessable();

        $validToken = Password::broker()->createToken($user);
        $this->postJson('/api/reset-password', [
            'token' => $validToken,
            'email' => 'badreset@example.test',
            'password' => 'NewPass123',
            'password_confirmation' => 'Different123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }
}
