<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\FeeBearer;
use App\Events\DonationAlertDispatched;
use App\Events\OverlayControlEvent;
use App\Events\OverlayControlSkip;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\OverlayQueue;
use App\Models\User;
use App\Services\Media\YouTubeSearchService;
use App\Services\Payment\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OverlayLifecycleTtsAndDurationTest extends TestCase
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
            'username' => 'tippingu_test',
            'display_name' => 'TipPingu Test',
            'min_amount' => 1000,
            'mediashare_rate_per_second' => 100,
            'mediashare_min_amount' => 5000,
            'mediashare_max_duration_seconds' => 180,
            'fee_bearer' => FeeBearer::Donor,
        ]);
    }

    public function test_estimate_and_donation_compute_backend_duration_and_resist_tampering(): void
    {
        $cases = [
            [1000, 10, false],
            [5000, 50, false],
            [10000, 100, false],
            [15000, 150, false],
            [20000, 200, false], // no manual mediashare max cap
        ];

        foreach ($cases as [$amount, $expectedSeconds, $expectedCapped]) {
            $res = $this->getJson("/api/creators/{$this->creator->username}/estimate?amount={$amount}&payment_method=qris&media_type=video_link")
                ->assertOk();

            $this->assertSame($expectedSeconds, $res->json('media_duration.duration_seconds'));
            $this->assertSame($expectedCapped, $res->json('media_duration.is_capped'));
            $this->assertGreaterThan($amount, $res->json('gross_amount'), 'Donor fee bearer bumps gross_amount, which must not inflate duration.');
        }

        // Mock Midtrans gateway and Turnstile disabled for store()
        config(['services.turnstile.enabled' => false]);
        $this->mock(PaymentGateway::class, function ($mock): void {
            $mock->shouldReceive('charge')->andReturn([
                'transaction_id' => 'tx-dur-1',
                'payment_type' => 'qris',
                'qr_url' => 'https://example.test/qr.png',
                'details' => ['method' => 'qris'],
            ]);
        });

        $storeRes = $this->postJson('/api/donations', [
            'username' => $this->creator->username,
            'donor_name' => 'Budi',
            'amount' => 10000,
            'payment_method' => 'qris',
            'media_type' => 'video_link',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'play_duration_seconds' => 9999, // attempted tampering
            'duration_seconds' => 3600, // attempted tampering within validation max
        ])->assertCreated();

        $donation = Donation::where('order_id', $storeRes->json('order_id'))->firstOrFail();
        $this->assertSame(100, $donation->play_duration_seconds);

        // Changing creator rate later must NOT alter existing donation's approved duration
        $this->creator->update(['mediashare_rate_per_second' => 200, 'mediashare_max_duration_seconds' => 60]);
        $payload = DonationAlertDispatched::payload($donation->fresh());
        $this->assertSame(100, $payload['play_duration']);
    }

    public function test_neural_tts_used_when_configured_and_fallback_when_unavailable(): void
    {
        $token = (string) $this->creator->overlay_token;

        config([
            'services.tts.azure.api_key' => 'azure-key-123',
            'services.tts.azure.region' => 'southeastasia',
        ]);
        Http::fake([
            'southeastasia.tts.speech.microsoft.com/*' => Http::response('AZURE_NEURAL_MP3', 200, ['Content-Type' => 'audio/mpeg']),
        ]);

        $neuralRes = $this->get("/api/overlay/{$token}/tts?text=Budi+mengirim+sepuluh+ribu+rupiah")
            ->assertOk();
        $this->assertSame('azure', $neuralRes->headers->get('X-TTS-Provider'));
        $this->assertSame('1', $neuralRes->headers->get('X-TTS-Is-Neural'));
        $this->assertSame('AZURE_NEURAL_MP3', $neuralRes->getContent());

        // Now clear Azure key -> fallback must be flagged as non-neural
        config(['services.tts.azure.api_key' => '']);
        Http::fake([
            'translate.googleapis.com/translate_tts*' => Http::response('FALLBACK_MP3', 200, ['Content-Type' => 'audio/mpeg']),
        ]);

        $fallbackRes = $this->get("/api/overlay/{$token}/tts?text=Donasi+kedua+lima+ribu+rupiah")
            ->assertOk();
        $this->assertSame('google_translate', $fallbackRes->headers->get('X-TTS-Provider'));
        $this->assertSame('0', $fallbackRes->headers->get('X-TTS-Is-Neural'));
    }

    public function test_creator_tts_preferences_and_mute_unmute_persist_per_creator(): void
    {
        Sanctum::actingAs($this->user, ['creator:overlay', 'creator:read']);

        $this->patchJson('/api/creator/overlay/preferences', [
            'tts_enabled' => true,
            'tts_settings' => [
                'provider' => 'azure',
                'voice_gender' => 'male',
                'rate' => 1.12,
                'volume' => 90,
                'play_order' => 'media_first',
            ],
        ])->assertOk();

        $this->postJson('/api/creator/overlay/mute')->assertOk()->assertJsonPath('control_state.muted', true);
        $this->postJson('/api/creator/overlay/unmute')->assertOk()->assertJsonPath('control_state.muted', false);

        $fresh = $this->creator->fresh();
        $this->assertSame('azure', $fresh->ttsSettings()['provider']);
        $this->assertSame('male', $fresh->ttsSettings()['voice_gender']);
        $this->assertSame(90, $fresh->ttsSettings()['volume']);
        $this->assertSame('media_first', $fresh->ttsSettings()['play_order']);
        $this->assertFalse($fresh->alertControlState()['muted']);
    }

    public function test_three_sequential_donations_ack_and_advance_cleanly(): void
    {
        $token = (string) $this->creator->overlay_token;
        $donations = [];
        foreach ([1, 2, 3] as $i) {
            $d = Donation::create([
                'creator_id' => $this->creator->id,
                'order_id' => "ORDER-SEQ-{$i}",
                'payment_type' => 'qris',
                'currency' => 'IDR',
                'donor_name' => "Donatur {$i}",
                'requested_amount' => 10000,
                'gross_amount' => 10000,
                'fee_bearer' => 'creator',
                'message' => "Pesan {$i}",
                'media_type' => 'video_link',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'video_provider' => 'youtube',
                'video_embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
            ]);
            $d->forceFill(['status' => 'paid', 'paid_at' => now(), 'play_duration_seconds' => 100])->save();
            $q = OverlayQueue::create(['donation_id' => $d->id, 'creator_id' => $this->creator->id, 'state' => 'queued']);
            $donations[] = [$d, $q];
        }

        foreach ($donations as $idx => [$d, $q]) {
            $pending = $this->getJson("/api/overlay/{$token}/pending?channel=mediashare")->assertOk();
            $this->assertCount(3 - $idx, $pending->json('data'));
            $this->assertSame($q->public_id, $pending->json('data.0.id'));

            $this->postJson("/api/overlay/{$token}/ack/{$q->public_id}", ['state' => 'playing'])->assertOk();
            $this->postJson("/api/overlay/{$token}/ack/{$q->public_id}", ['state' => 'played'])->assertOk();
        }

        $finalPending = $this->getJson("/api/overlay/{$token}/pending?channel=mediashare")->assertOk();
        $this->assertCount(0, $finalPending->json('data'));
    }

    public function test_youtube_music_enforces_fixed_price_and_dashboard_hides_max_duration(): void
    {
        config(['services.turnstile.enabled' => false]);
        $this->mock(PaymentGateway::class, function ($mock): void {
            $mock->shouldReceive('charge')->andReturn([
                'transaction_id' => 'tx-music-1',
                'payment_type' => 'qris',
                'qr_url' => 'https://example.test/qr.png',
                'details' => ['method' => 'qris'],
            ]);
        });

        // Wrong amount for YouTube Music must be rejected at backend
        $this->postJson('/api/donations', [
            'username' => $this->creator->username,
            'donor_name' => 'Sari',
            'amount' => 10000,
            'payment_method' => 'qris',
            'media_type' => 'music',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertUnprocessable();

        // Exact Rp20.000 succeeds
        $this->postJson('/api/donations', [
            'username' => $this->creator->username,
            'donor_name' => 'Sari',
            'amount' => 20000,
            'payment_method' => 'qris',
            'media_type' => 'music',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertCreated();

        $profilePartial = (string) file_get_contents(resource_path('views/dashboard/partials/profile-settings.blade.php'));
        $this->assertStringNotContainsString('setMediashareMaxDuration', $profilePartial);
    }

    public function test_mediashare_supports_from_100_perak_up_to_trillion(): void
    {
        $this->creator->update([
            'min_amount' => 100,
            'mediashare_min_amount' => 100,
            'mediashare_rate_per_second' => 100,
        ]);

        $res100 = $this->getJson("/api/creators/{$this->creator->username}/estimate?amount=100&payment_method=qris&media_type=video_link")
            ->assertOk();
        $this->assertSame(1, $res100->json('media_duration.duration_seconds'));

        $resTrillion = $this->getJson("/api/creators/{$this->creator->username}/estimate?amount=1000000000000&payment_method=qris&media_type=video_link")
            ->assertOk();
        $this->assertSame(10_000_000_000, $resTrillion->json('media_duration.raw_seconds'));
    }

    public function test_non_music_youtube_video_is_rejected_for_music_donation(): void
    {
        config([
            'services.turnstile.enabled' => false,
            'services.youtube.api_key' => 'test-yt-key',
        ]);
        Http::fake([
            'www.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [
                    [
                        'id' => 'abc12345678',
                        'snippet' => [
                            'categoryId' => '22',
                            'title' => 'Vlog Jalan Jalan Seharian',
                            'channelTitle' => 'Vlog Channel',
                        ],
                        'contentDetails' => ['duration' => 'PT5M10S'],
                    ],
                ],
            ], 200),
        ]);

        $res = $this->postJson('/api/donations', [
            'username' => $this->creator->username,
            'donor_name' => 'Budi',
            'amount' => 20000,
            'payment_method' => 'qris',
            'media_type' => 'music',
            'video_url' => 'https://www.youtube.com/watch?v=abc12345678',
        ])->assertUnprocessable();

        $this->assertStringContainsString('bukan kategori musik', (string) $res->json('message'));
    }

    public function test_strict_is_music_video_blocks_blacklisted_category_10_and_accepts_official_topic(): void
    {
        config(['services.youtube.api_key' => 'test-yt-key']);
        Http::fake([
            'www.googleapis.com/youtube/v3/videos*' => Http::sequence()
                ->push([
                    'items' => [
                        [
                            'id' => 'blk12345678',
                            'snippet' => [
                                'categoryId' => '10',
                                'title' => 'Reaction Lagu Viral Podcast',
                                'channelTitle' => 'Reactor Channel',
                            ],
                            'contentDetails' => ['duration' => 'PT4M00S'],
                        ],
                    ],
                ], 200)
                ->push([
                    'items' => [
                        [
                            'id' => 'spr12345678',
                            'snippet' => [
                                'categoryId' => '10',
                                'title' => 'My Sprunki OC: Kebi',
                                'channelTitle' => 'Random Creator',
                            ],
                            'contentDetails' => ['duration' => 'PT2M10S'],
                        ],
                    ],
                ], 200)
                ->push([
                    'items' => [
                        [
                            'id' => 'ok_12345678',
                            'snippet' => [
                                'categoryId' => '10',
                                'title' => 'Dan',
                                'channelTitle' => 'Sheila On 7 - Topic',
                            ],
                            'contentDetails' => ['duration' => 'PT4M45S'],
                            'topicDetails' => [
                                'topicCategories' => ['https://en.wikipedia.org/wiki/Pop_music'],
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $yt = app(YouTubeSearchService::class);
        $this->assertFalse($yt->isMusicVideo('https://www.youtube.com/watch?v=blk12345678'));
        $this->assertFalse($yt->isMusicVideo('https://www.youtube.com/watch?v=spr12345678'));
        $this->assertTrue($yt->isMusicVideo('https://www.youtube.com/watch?v=ok_12345678'));
    }

    public function test_dashboard_overlay_control_endpoint_requires_auth_validates_and_exposes_in_polling(): void
    {
        // Unauthenticated -> 401
        $this->postJson('/dashboard/overlay/control', ['action' => 'pause'])->assertUnauthorized();

        Sanctum::actingAs($this->user, ['creator:overlay', 'creator:read']);

        // Invalid action -> 422
        $this->postJson('/dashboard/overlay/control', ['action' => 'destroy_all'])->assertUnprocessable();

        // Valid command -> stored in cache & returned in overlay pending polling
        $ctrl = $this->postJson('/dashboard/overlay/control', ['action' => 'mute'])->assertOk();
        $cmdId = $ctrl->json('control.command_id');
        $this->assertNotEmpty($cmdId);
        $this->assertSame('mute', $ctrl->json('control.action'));

        $token = (string) $this->creator->overlay_token;
        $this->getJson("/api/overlay/{$token}/pending?channel=music")
            ->assertOk()
            ->assertJsonPath('control.command_id', $cmdId)
            ->assertJsonPath('control.action', 'mute');

        // Skip active playing alert -> marks queue item skipped without crashing
        $donation = Donation::create([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORDER-SKIP-CTRL-1',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'donor_name' => 'Skip Tester',
            'requested_amount' => 20000,
            'gross_amount' => 20000,
            'fee_bearer' => 'creator',
            'message' => 'Test skip',
            'media_type' => 'music',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'video_provider' => 'youtube',
            'video_embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
        ]);
        $donation->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        $queue = OverlayQueue::create([
            'donation_id' => $donation->id,
            'creator_id' => $this->creator->id,
            'state' => 'playing',
        ]);

        Event::fake([OverlayControlSkip::class, OverlayControlEvent::class]);
        $skipRes = $this->postJson('/dashboard/overlay/control', ['action' => 'skip'])->assertOk();
        $this->assertSame('skip', $skipRes->json('control.action'));
        $this->assertSame('skipped', $queue->fresh()->state->value);
        Event::assertDispatched(OverlayControlSkip::class);
    }

    public function test_avatar_fallback_route_serves_uploaded_photo(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->user, ['creator:read']);

        $img = UploadedFile::fake()->image('avatar.png', 120, 120);
        $res = $this->post('/api/profile/photo', ['avatar' => $img], ['Accept' => 'application/json'])->assertOk();
        $avatarUrl = (string) $res->json('avatar_url');

        $this->get($avatarUrl)->assertOk();
    }
}
