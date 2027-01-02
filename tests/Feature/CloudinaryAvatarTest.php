<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CloudinaryAvatarTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Creator $creator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $this->user->id,
            'username' => 'cloud_creator',
            'display_name' => 'Cloud Creator',
            'min_amount' => 1000,
        ]);
    }

    public function test_avatar_uploads_to_cloudinary_when_configured_and_deletes_old_cloudinary_photo(): void
    {
        config([
            'cloudinary.url' => 'cloudinary://test_key:test_secret@demo-cloud',
            'cloudinary.cloud_name' => null,
            'cloudinary.api_key' => null,
            'cloudinary.api_secret' => null,
            'cloudinary.avatar_folder' => 'tippingu/avatars',
        ]);

        $this->user->forceFill([
            'profile_photo_path' => 'https://res.cloudinary.com/demo-cloud/image/upload/v123/tippingu/avatars/old_pic.png',
        ])->save();
        $this->creator->update([
            'avatar_path' => 'https://res.cloudinary.com/demo-cloud/image/upload/v123/tippingu/avatars/old_pic.png',
        ]);

        Http::fake([
            'api.cloudinary.com/v1_1/demo-cloud/image/upload' => Http::response([
                'secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v456/tippingu/avatars/new_pic.png',
                'public_id' => 'tippingu/avatars/new_pic',
            ], 200),
            'api.cloudinary.com/v1_1/demo-cloud/image/destroy' => Http::response([
                'result' => 'ok',
            ], 200),
        ]);

        Sanctum::actingAs($this->user, ['creator:read']);
        $file = UploadedFile::fake()->image('avatar.png', 200, 200);

        $this->post('/api/profile/photo', ['avatar' => $file], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('avatar_url', 'https://res.cloudinary.com/demo-cloud/image/upload/v456/tippingu/avatars/new_pic.png');

        $expectedUrl = 'https://res.cloudinary.com/demo-cloud/image/upload/v456/tippingu/avatars/new_pic.png';
        $this->assertSame($expectedUrl, $this->user->fresh()->profile_photo_path);
        $this->assertSame($expectedUrl, $this->user->fresh()->profile_photo_url);
        $this->assertSame($expectedUrl, $this->creator->fresh()->avatar_url);

        Http::assertSent(fn ($req): bool => str_contains($req->url(), '/image/upload'));
        Http::assertSent(fn ($req): bool => str_contains($req->url(), '/image/destroy')
            && ($req['public_id'] ?? null) === 'tippingu/avatars/old_pic');

        // Donate page renders full Cloudinary URL directly without /storage/ prefix
        $this->get('/u/cloud_creator')
            ->assertOk()
            ->assertSee($expectedUrl, false);
    }

    public function test_avatar_falls_back_to_local_public_disk_when_cloudinary_not_configured(): void
    {
        config([
            'cloudinary.url' => null,
            'cloudinary.cloud_name' => null,
            'cloudinary.api_key' => null,
            'cloudinary.api_secret' => null,
            'cloudinary.upload_preset' => null,
        ]);
        Storage::fake('public');

        Sanctum::actingAs($this->user, ['creator:read']);
        $file = UploadedFile::fake()->image('local-avatar.png', 150, 150);

        $res = $this->post('/api/profile/photo', ['avatar' => $file], ['Accept' => 'application/json'])
            ->assertOk();

        $avatarUrl = (string) $res->json('avatar_url');
        $this->assertStringStartsWith('/storage/avatars/', $avatarUrl);
        Storage::disk('public')->assertExists($this->user->fresh()->profile_photo_path);
    }

    public function test_malformed_cloudinary_url_returns_502_instead_of_silent_local_fallback(): void
    {
        config([
            'cloudinary.url' => 'not-a-valid-cloudinary-url',
            'cloudinary.cloud_name' => null,
            'cloudinary.api_key' => null,
            'cloudinary.api_secret' => null,
            'cloudinary.upload_preset' => null,
        ]);
        Storage::fake('public');

        Sanctum::actingAs($this->user, ['creator:read']);
        $file = UploadedFile::fake()->image('avatar.png', 150, 150);

        $this->post('/api/profile/photo', ['avatar' => $file], ['Accept' => 'application/json'])
            ->assertStatus(502);

        $this->assertNull($this->user->fresh()->profile_photo_path);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }
}
