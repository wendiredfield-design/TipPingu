<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_can_register_and_receives_scoped_expiring_token(): void
    {
        $res = $this->postJson('/api/register', [
            'name' => 'Kreator Baru',
            'username' => 'kreator_baru',
            'email' => 'baru@example.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $res->assertCreated()
            ->assertJsonStructure(['token', 'expires_in_hours', 'creator' => ['id', 'username', 'donate_url', 'overlay_url']]);

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertFalse($user->is_admin);
        $this->assertNotNull($user->creator);

        $tokenRecord = $user->tokens()->firstOrFail();
        $this->assertNotNull($tokenRecord->expires_at);
        $this->assertContains('creator:read', $tokenRecord->abilities);
        $this->assertContains('creator:overlay', $tokenRecord->abilities);
        $this->assertContains('creator:payout', $tokenRecord->abilities);
        $this->assertNotContains('admin:payout', $tokenRecord->abilities);
    }

    public function test_login_logout_and_token_revocation(): void
    {
        $user = User::factory()->create([
            'email' => 'demo@example.test',
            'password' => Hash::make('Secret123'),
        ]);
        Creator::create([
            'user_id' => $user->id,
            'username' => 'demo',
            'display_name' => 'Demo Creator',
        ]);

        // Bad password
        $this->postJson('/api/login', [
            'email' => 'demo@example.test',
            'password' => 'WrongPassword',
        ])->assertUnauthorized();

        // Good password
        $login = $this->postJson('/api/login', [
            'email' => 'demo@example.test',
            'password' => 'Secret123',
        ])->assertOk();

        $token = $login->json('token');

        $this->withToken($token)->getJson('/api/creator/me')
            ->assertOk()
            ->assertJsonPath('creator.username', 'demo');

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        // Token revoked in DB
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_expired_sanctum_token_is_rejected(): void
    {
        $user = User::factory()->create();
        Creator::create([
            'user_id' => $user->id,
            'username' => 'expiring',
            'display_name' => 'Expiring Creator',
        ]);

        $token = $user->createToken('old', ['creator:read'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/creator/me')->assertUnauthorized();
    }

    public function test_protected_creator_endpoints_require_authentication(): void
    {
        $this->getJson('/api/creator/me')->assertUnauthorized();
        $this->getJson('/api/creator/donations')->assertUnauthorized();
        $this->getJson('/api/creator/wallet')->assertUnauthorized();
        $this->getJson('/api/creator/payouts')->assertUnauthorized();
        $this->postJson('/api/creator/payouts', [])->assertUnauthorized();
        $this->postJson('/api/creator/overlay/skip')->assertUnauthorized();
        $this->postJson('/api/creator/overlay/replay/1')->assertUnauthorized();
        $this->postJson('/api/creator/overlay/regenerate-token')->assertUnauthorized();
        $this->getJson('/api/admin/payouts')->assertUnauthorized();
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'nobody@example.test',
                'password' => 'WrongPass1',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/login', [
            'email' => 'nobody@example.test',
            'password' => 'WrongPass1',
        ])->assertTooManyRequests();
    }
}
