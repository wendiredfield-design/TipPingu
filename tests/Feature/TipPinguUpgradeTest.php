<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\OverlayControlEvent;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\OverlayQueue;
use App\Models\User;
use App\Services\Media\MediaEmbedService;
use App\Services\Media\MediaUploadService;
use App\Services\Tts\TextToSpeechService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TipPinguUpgradeTest extends TestCase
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
            'username' => 'upgrade_creator',
            'display_name' => 'Upgrade Creator',
            'min_amount' => 1000,
        ]);
    }

    public function test_universal_media_detects_all_major_platforms_and_rejects_unsafe_urls(): void
    {
        $embed = app(MediaEmbedService::class);

        $cases = [
            ['https://www.tiktok.com/@creator/video/7456789012345678901', 'tiktok', 'social', 'https://www.tiktok.com/player/v1/'],
            ['https://www.instagram.com/reel/Cxyz12345/', 'instagram', 'social', 'https://www.instagram.com/reel/Cxyz12345/embed/'],
            ['https://www.instagram.com/p/Abcd12345/', 'instagram', 'social', 'https://www.instagram.com/p/Abcd12345/embed/'],
            ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=45s', 'youtube', 'video', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'youtube', 'video', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            ['https://music.youtube.com/watch?v=dQw4w9WgXcQ', 'youtube', 'music', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            ['https://www.facebook.com/reel/123456789012345', 'facebook', 'social', 'https://www.facebook.com/plugins/video.php?href='],
            ['https://x.com/user/status/1234567890123456789', 'twitter', 'social', 'https://platform.twitter.com/embed/Tweet.html?id=1234567890123456789'],
            ['https://www.twitch.tv/videos/987654321', 'twitch', 'video', 'https://player.twitch.tv/?video=987654321'],
            ['https://vimeo.com/12345678', 'vimeo', 'video', 'https://player.vimeo.com/video/12345678'],
            ['https://www.dailymotion.com/video/x8abcde', 'dailymotion', 'video', 'https://www.dailymotion.com/embed/video/x8abcde'],
            ['https://streamable.com/abcd12', 'streamable', 'video', 'https://streamable.com/e/abcd12'],
            ['https://open.spotify.com/track/4uLU6hMCjMI75M1A2tKUQC', 'spotify', 'music', 'https://open.spotify.com/embed/track/4uLU6hMCjMI75M1A2tKUQC'],
            ['https://soundcloud.com/artist/track-name', 'soundcloud', 'music', 'https://w.soundcloud.com/player/?url='],
            ['https://music.apple.com/id/album/song/123456?i=789', 'apple_music', 'music', 'https://embed.music.apple.com/id/album/song/123456?i=789'],
            ['https://cdn.example.com/photo.webp', 'direct_image', 'image', 'https://cdn.example.com/photo.webp'],
            ['https://cdn.example.com/clip.mp4', 'direct_video', 'video', 'https://cdn.example.com/clip.mp4'],
            ['https://cdn.example.com/sound.mp3', 'direct_audio', 'audio', 'https://cdn.example.com/sound.mp3'],
        ];

        foreach ($cases as [$url, $provider, $category, $embedPrefix]) {
            $res = $embed->resolve($url);
            $this->assertSame($provider, $res['provider'], "Provider mismatch for {$url}");
            $this->assertSame($category, $res['category'], "Category mismatch for {$url}");
            $this->assertTrue($res['playable'], "Expected playable for {$url}");
            $this->assertStringStartsWith($embedPrefix, (string) $res['embed_url'], "Embed prefix mismatch for {$url}");
        }

        // Unsafe URLs must throw InvalidArgumentException
        foreach (['javascript:alert(1)', 'http://127.0.0.1/secret', 'http://localhost:8080/admin', 'ftp://example.com/file.mp4'] as $bad) {
            try {
                $embed->resolve($bad);
                $this->fail("Expected exception for unsafe URL: {$bad}");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_media_upload_service_accepts_images_and_rejects_svg_or_php(): void
    {
        Storage::fake('local');
        $service = app(MediaUploadService::class);

        $img = UploadedFile::fake()->image('meme.png', 320, 240);
        $asset = $service->storeImage($img, $this->user->id, $this->creator->id, 'donation', 1);
        $this->assertSame('image', $asset->kind);
        Storage::disk('local')->assertExists($asset->path);

        // SVG must be rejected
        $svg = UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->expectException(InvalidArgumentException::class);
        $service->storeImage($svg, $this->user->id, $this->creator->id);
    }

    public function test_neural_tts_normalizes_indonesian_and_falls_back_cleanly(): void
    {
        $tts = app(TextToSpeechService::class);

        $normalized = $tts->normalize('Semangat terus yg nonton! https://spam.test Saya kirim Rp 10.000 utK kontennya!! 🎉');
        $this->assertStringNotContainsString('https://', $normalized);
        $this->assertStringNotContainsString('🎉', $normalized);
        $this->assertStringContainsString('yang', $normalized);
        $this->assertStringContainsString('untuk', $normalized);
        $this->assertStringContainsString('sepuluh ribu rupiah', $normalized);

        $this->assertSame('', $tts->normalize('   '));

        // Simulate Azure failure -> automatic fallback to Google Translate MP3
        config([
            'services.tts.azure.api_key' => 'test-azure-key',
            'services.tts.azure.region' => 'southeastasia',
        ]);
        Http::fake([
            'southeastasia.tts.speech.microsoft.com/*' => Http::response('err', 500),
            'translate.googleapis.com/translate_tts*' => Http::response('FALLBACK_MP3', 200, ['Content-Type' => 'audio/mpeg']),
        ]);

        $res = $tts->synthesize('Halo semuanya, sepuluh ribu rupiah!', ['provider' => 'azure', 'voice_gender' => 'female']);
        $this->assertNotNull($res);
        $this->assertSame('google_translate', $res['provider']);
        $this->assertSame('FALLBACK_MP3', $res['audio']);
    }

    public function test_profile_photo_persists_for_non_creator_user_and_preserves_old_on_error(): void
    {
        Storage::fake('public');
        $plainUser = User::factory()->create();
        Sanctum::actingAs($plainUser, ['creator:read']);

        $first = UploadedFile::fake()->image('first.png', 200, 200);
        $res1 = $this->post('/api/profile/photo', ['avatar' => $first], ['Accept' => 'application/json'])->assertOk();
        $firstPath = $plainUser->fresh()->profile_photo_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->assertSame('/storage/'.$firstPath, $res1->json('avatar_url'));

        // Invalid upload (executable/pdf) must be rejected and MUST preserve old photo
        $bad = UploadedFile::fake()->create('evil.php', 10, 'application/x-php');
        $this->post('/api/profile/photo', ['avatar' => $bad], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertSame($firstPath, $plainUser->fresh()->profile_photo_path);
        Storage::disk('public')->assertExists($firstPath);
    }

    public function test_alert_control_center_actions_and_cross_creator_isolation(): void
    {
        Event::fake([OverlayControlEvent::class]);
        Sanctum::actingAs($this->user, ['creator:read', 'creator:overlay']);

        $paid = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORD-CC-PAID-1',
            'donor_name' => 'Rina',
            'requested_amount' => 15000,
            'gross_amount' => 15000,
            'status' => 'paid',
            'message' => 'Gas terus!',
            'paid_at' => now(),
        ]);
        $queue = OverlayQueue::create([
            'creator_id' => $this->creator->id,
            'donation_id' => $paid->id,
            'state' => 'queued',
        ]);

        // Pending donation must NEVER appear in control center queue
        $pending = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORD-CC-PENDING-1',
            'donor_name' => 'Pending Guy',
            'requested_amount' => 50000,
            'gross_amount' => 50000,
            'status' => 'pending',
        ]);
        OverlayQueue::create(['creator_id' => $this->creator->id, 'donation_id' => $pending->id, 'state' => 'queued']);

        $this->getJson('/api/creator/overlay/queue')
            ->assertOk()
            ->assertJsonCount(1, 'queue')
            ->assertJsonPath('queue.0.name', 'Rina');

        // Pause / Resume / Stop / Mute / Unmute
        $this->postJson('/api/creator/overlay/pause')->assertOk()->assertJsonPath('control_state.paused', true);
        $this->postJson('/api/creator/overlay/resume')->assertOk()->assertJsonPath('control_state.paused', false);
        $this->postJson('/api/creator/overlay/stop')->assertOk()->assertJsonPath('control_state.stopped', true);
        $this->postJson('/api/creator/overlay/mute')->assertOk()->assertJsonPath('control_state.muted', true);
        $this->postJson('/api/creator/overlay/unmute')->assertOk()->assertJsonPath('control_state.muted', false);

        // Priority & Hold
        $this->postJson("/api/creator/overlay/queue/{$queue->public_id}/priority", ['priority' => 50])
            ->assertOk()->assertJsonPath('priority', 50);
        $this->postJson("/api/creator/overlay/queue/{$queue->public_id}/hold", ['is_held' => true])
            ->assertOk()->assertJsonPath('is_held', true);

        // Held item hidden from overlay pending
        $this->getJson("/api/overlay/{$this->creator->overlay_token}/pending")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Cross-creator isolation: another creator cannot modify or skip this queue item
        $otherUser = User::factory()->create();
        Creator::create([
            'user_id' => $otherUser->id,
            'username' => 'other_cc_creator',
            'display_name' => 'Other CC',
        ]);
        Sanctum::actingAs($otherUser, ['creator:read', 'creator:overlay']);
        $this->postJson("/api/creator/overlay/queue/{$queue->public_id}/priority", ['priority' => 99])->assertNotFound();
        $this->deleteJson("/api/creator/overlay/queue/{$queue->public_id}")->assertNotFound();

        // Back to owner: Clear queue skips alert WITHOUT deleting donation
        Sanctum::actingAs($this->user, ['creator:read', 'creator:overlay']);
        $this->postJson('/api/creator/overlay/clear-queue')->assertOk();
        $this->assertDatabaseHas('donations', ['id' => $paid->id, 'status' => 'paid']);
        $this->assertDatabaseHas('overlay_queues', ['id' => $queue->id, 'state' => 'skipped']);

        // Replay last re-queues paid donation
        $this->postJson('/api/creator/overlay/replay-last')->assertOk();
        $this->assertDatabaseHas('overlay_queues', ['id' => $queue->id, 'state' => 'queued']);

        // Update TTS & Control Center preferences
        $this->patchJson('/api/creator/overlay/preferences', [
            'tts_enabled' => true,
            'tts_settings' => [
                'provider' => 'google_translate',
                'voice_gender' => 'male',
                'rate' => 1.05,
                'max_length' => 250,
            ],
            'control_state' => [
                'image_enabled' => false,
                'show_without_message' => false,
            ],
        ])->assertOk()
            ->assertJsonPath('tts_settings.voice_gender', 'male')
            ->assertJsonPath('control_state.image_enabled', false);

        Event::assertDispatched(OverlayControlEvent::class);
    }

    public function test_overlay_unifies_tiktok_with_youtube_and_has_audio_unlock_and_sequential_tts(): void
    {
        $overlay = (string) file_get_contents(resource_path('views/overlay.blade.php'));
        $this->assertStringNotContainsString("videoWrap.style.aspectRatio = '9 / 16'", $overlay);
        $this->assertStringContainsString("videoWrap.style.aspectRatio = '16 / 9'", $overlay);
        $this->assertStringContainsString('id="audioUnlockBtn"', $overlay);
        $this->assertStringContainsString('triggerMediaAfterTts', $overlay);
        $this->assertStringContainsString('effectiveAudioVolume', $overlay);
    }

    public function test_donate_page_launches_midtrans_immediately_and_has_remember_me(): void
    {
        $donate = (string) file_get_contents(resource_path('views/donate.blade.php'));
        $launchPos = strpos($donate, 'const redirected = launchMidtransImmediately(data);');
        $showAfterPos = strpos($donate, 'showPayment(data);', (int) $launchPos);

        $this->assertNotFalse($launchPos);
        $this->assertNotFalse($showAfterPos);
        $this->assertLessThan($showAfterPos, $launchPos);

        $this->assertStringContainsString('id="rememberDonorCheck"', $donate);
        $this->assertStringContainsString('Ingat saya', $donate);
        $this->assertStringContainsString('id="forgetDonorBtn"', $donate);
        $this->assertStringContainsString('tippingu_remember_donor_name', $donate);
    }
}
