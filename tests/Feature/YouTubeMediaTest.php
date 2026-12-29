<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Jobs\ProcessPaidDonation;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use App\Services\Payment\PaymentGateway;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class YouTubeMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config([
            'services.youtube.key' => 'server-only-test-key',
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
            'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        ]);
    }

    public function test_youtube_search_returns_only_embeddable_video_metadata_and_caches_results(): void
    {
        Http::fake([
            'https://youtube.googleapis.com/youtube/v3/search*' => Http::response([
                'items' => [['id' => ['videoId' => 'dQw4w9WgXcQ']]],
            ]),
            'https://youtube.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [$this->youtubeItem()],
            ]),
        ]);
        $creator = $this->creator(['video_share_enabled' => true]);

        $first = $this->postJson('/api/youtube/search', [
            'username' => $creator->username,
            'q' => 'sample song',
            'category' => 'video',
        ])->assertOk()
            ->assertJsonPath('data.0.video_id', 'dQw4w9WgXcQ')
            ->assertJsonPath('data.0.title', 'Sample Video')
            ->assertJsonPath('data.0.channel', 'Sample Channel')
            ->assertJsonPath('data.0.duration_seconds', 180)
            ->assertJsonPath('data.0.embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0')
            ->assertJsonPath('minimum_amount', 10000);

        $this->postJson('/api/youtube/search', [
            'username' => $creator->username,
            'q' => 'sample song',
            'category' => 'video',
        ])->assertOk();

        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), 'key=server-only-test-key'));
        $this->assertStringNotContainsString('server-only-test-key', $first->getContent());
    }

    public function test_search_falls_back_to_paste_link_when_daily_search_budget_is_exhausted(): void
    {
        Http::fake();
        $creator = $this->creator(['music_share_enabled' => true]);
        $quotaKey = 'youtube:search:quota:'.now('UTC')->toDateString();
        Cache::put($quotaKey, 100, now('UTC')->endOfDay());

        $this->postJson('/api/youtube/search', [
            'username' => $creator->username,
            'q' => 'song',
            'category' => 'music',
        ])->assertStatus(429)
            ->assertJsonPath('fallback', 'paste_link');

        Http::assertNothingSent();
    }

    public function test_youtube_search_is_rejected_when_creator_disables_video(): void
    {
        Http::fake();
        $creator = $this->creator(['video_share_enabled' => false]);

        $this->postJson('/api/youtube/search', [
            'username' => $creator->username,
            'q' => 'sample',
            'category' => 'video',
        ])->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_donation_page_shows_youtube_search_and_paste_link_options_for_enabled_creator(): void
    {
        $creator = $this->creator(['video_share_enabled' => true]);

        $response = $this->get("/u/{$creator->username}")
            ->assertOk()
            ->assertSee('Cari di YouTube')
            ->assertSee('Tempel Link')
            ->assertSee('Validasi')
            ->assertSee('Mulai dari detik');

        $this->assertStringNotContainsString('server-only-test-key', $response->getContent());
    }

    public function test_paste_link_is_checked_server_side_and_non_embeddable_videos_are_rejected(): void
    {
        Http::fake([
            'https://youtube.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [$this->youtubeItem(['embeddable' => false])],
            ]),
        ]);
        $creator = $this->creator(['video_share_enabled' => true]);

        $this->postJson('/api/youtube/inspect', [
            'username' => $creator->username,
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'category' => 'video',
        ])->assertUnprocessable();
    }

    public function test_video_blacklists_are_applied_to_server_validated_metadata(): void
    {
        Http::fake([
            'https://youtube.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [$this->youtubeItem()],
            ]),
        ]);
        $creator = $this->creator([
            'video_share_enabled' => true,
            'media_blacklist_terms' => ['sample channel'],
        ]);

        $this->postJson('/api/youtube/inspect', [
            'username' => $creator->username,
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'category' => 'video',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Video ini tidak diizinkan oleh kreator.');
    }

    public function test_youtube_api_key_is_never_returned_and_missing_key_is_explicit(): void
    {
        Http::fake();
        $creator = $this->creator(['video_share_enabled' => true]);
        config(['services.youtube.key' => null]);

        $response = $this->postJson('/api/youtube/search', [
            'username' => $creator->username,
            'q' => 'sample',
            'category' => 'video',
        ])->assertStatus(503)
            ->assertJsonPath('message', 'Pencarian dan validasi YouTube belum dikonfigurasi.');

        $this->assertStringNotContainsString('server-only-test-key', $response->getContent());
        Http::assertNothingSent();
    }

    public function test_legacy_video_alerts_remain_visible_when_new_youtube_setting_is_disabled(): void
    {
        $creator = $this->creator(['video_share_enabled' => false]);
        $donation = Donation::forceCreate([
            'creator_id' => $creator->id,
            'order_id' => '01J00000000000000000000501',
            'donor_name' => 'Siti',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'media_type' => 'video_link',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'video_provider' => 'youtube',
            'status' => 'paid',
        ]);

        $this->assertTrue(DonationAlertDispatched::payload($donation)['media_enabled']);
    }

    public function test_creator_can_update_overlay_and_independent_youtube_media_settings(): void
    {
        $user = User::factory()->create();
        $creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'settings_youtube_creator',
            'display_name' => 'Settings YouTube Creator',
        ]);
        $token = $user->createToken('dashboard', ['creator:read'])->plainTextToken;

        $this->withToken($token)->patchJson('/api/creator/settings', [
            'min_amount' => 1000,
            'max_message_length' => 200,
            'fee_bearer' => 'creator',
            'tts_enabled' => true,
            'overlay_enabled' => false,
            'video_share_enabled' => true,
            'music_share_enabled' => false,
            'video_min_amount' => 4000,
            'music_min_amount' => 6000,
            'video_volume' => 65,
            'music_volume' => 35,
            'media_rate_amount' => 1000,
            'media_rate_seconds' => 5,
            'media_min_seconds' => 10,
            'media_max_seconds' => 120,
            'media_blacklist_terms' => ['blocked title'],
            'media_blacklist_video_ids' => ['dQw4w9WgXcQ'],
        ])->assertOk()
            ->assertJsonPath('creator.overlay_enabled', false)
            ->assertJsonPath('creator.video_share_enabled', true)
            ->assertJsonPath('creator.music_share_enabled', false)
            ->assertJsonPath('creator.video_volume', 65)
            ->assertJsonPath('creator.media_blacklist_terms.0', 'blocked title');

        $this->assertDatabaseHas('creators', [
            'id' => $creator->id,
            'overlay_enabled' => false,
            'video_share_enabled' => true,
            'music_share_enabled' => false,
            'video_min_amount' => 4000,
            'music_min_amount' => 6000,
            'video_volume' => 65,
            'music_volume' => 35,
        ]);
    }

    public function test_minimum_duration_cannot_exceed_maximum_duration_in_creator_settings(): void
    {
        $user = User::factory()->create();
        Creator::create([
            'user_id' => $user->id,
            'username' => 'invalid_duration_creator',
            'display_name' => 'Invalid Duration Creator',
        ]);
        $token = $user->createToken('dashboard', ['creator:read'])->plainTextToken;

        $this->withToken($token)->patchJson('/api/creator/settings', [
            'min_amount' => 1000,
            'max_message_length' => 200,
            'fee_bearer' => 'creator',
            'tts_enabled' => true,
            'media_min_seconds' => 90,
            'media_max_seconds' => 30,
        ])->assertUnprocessable();
    }

    public function test_donation_snapshots_duration_then_paid_processing_queues_it_once(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
            'https://youtube.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [$this->youtubeItem()],
            ]),
        ]);

        $creator = $this->creator([
            'min_amount' => 1000,
            'video_share_enabled' => true,
            'video_min_amount' => 2000,
        ]);
        $remote = [
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'order_id' => null,
            'transaction_id' => 'tx-youtube-media',
            'currency' => 'IDR',
            'payment_type' => 'qris',
            'gross_amount' => '2000.00',
        ];
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')->once()->andReturn([
            'transaction_id' => 'tx-youtube-media',
            'payment_type' => 'qris',
            'qr_url' => 'https://payments.example.test/qris',
        ]);
        $gateway->shouldReceive('status')->twice()->andReturnUsing(function (string $orderId) use (&$remote): array {
            $remote['order_id'] = $orderId;

            return $remote;
        });
        $this->app->instance(PaymentGateway::class, $gateway);

        $response = $this->postJson('/api/donations', [
            'username' => $creator->username,
            'donor_name' => 'Donatur YouTube',
            'amount' => 2000,
            'payment_method' => 'qris',
            'media_type' => 'video_link',
            'media_category' => 'video',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'video_start_seconds' => 15,
            'cf-turnstile-response' => 'test-turnstile-token',
        ])->assertCreated()
            ->assertJsonPath('media.media_category', 'video')
            ->assertJsonPath('media.media_play_duration_seconds', 10)
            ->assertJsonPath('media.youtube_start_seconds', 15);

        $donation = Donation::where('order_id', $response->json('order_id'))->firstOrFail();
        $this->assertSame('pending', $donation->status->value);
        $this->assertSame(10, $donation->media_play_duration_seconds);
        $this->assertDatabaseCount('overlay_queues', 0);

        $creator->update(['media_rate_seconds' => 20]);
        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);
        $job = new ProcessPaidDonation($donation->order_id);
        $job->handle($gateway, app(WalletService::class));
        $job->handle($gateway, app(WalletService::class));

        $this->assertSame('paid', $donation->fresh()->status->value);
        $this->assertDatabaseHas('overlay_queues', [
            'donation_id' => $donation->id,
            'state' => 'queued',
            'media_play_duration_seconds' => 10,
        ]);
        $this->assertDatabaseCount('overlay_queues', 1);
        $alert = DonationAlertDispatched::payload($donation->fresh(['creator', 'overlayQueue']));
        $this->assertSame(10, $alert['media_play_duration_seconds']);
        $this->assertSame('dQw4w9WgXcQ', $alert['youtube_video_id']);
        $this->assertTrue($alert['media_enabled']);
    }

    public function test_overlay_skip_is_visible_to_polling_clients_without_reverb(): void
    {
        $user = User::factory()->create();
        $creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'skip_poll_creator',
            'display_name' => 'Skip Poll Creator',
        ]);
        $donation = Donation::forceCreate([
            'creator_id' => $creator->id,
            'order_id' => '01J00000000000000000000500',
            'donor_name' => 'Siti',
            'requested_amount' => 25000,
            'gross_amount' => 25000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $creator->overlayQueues()->create([
            'donation_id' => $donation->id,
            'state' => 'playing',
        ]);
        $token = $user->createToken('dashboard', ['creator:overlay'])->plainTextToken;
        Event::fake();

        $this->withToken($token)->postJson('/api/creator/overlay/skip')->assertOk();

        $this->getJson("/api/overlay/{$creator->overlay_token}/pending")
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('skipped_ids.0', $donation->id);
        $this->assertDatabaseHas('overlay_queues', ['donation_id' => $donation->id, 'state' => 'skipped']);
    }

    public function test_disabling_overlay_blocks_page_and_pending_endpoint(): void
    {
        $creator = $this->creator(['overlay_enabled' => false]);

        $this->get("/overlay/{$creator->overlay_token}")->assertNotFound();
        $this->getJson("/api/overlay/{$creator->overlay_token}/pending")->assertNotFound();
    }

    private function creator(array $attributes = []): Creator
    {
        return Creator::create($attributes + [
            'user_id' => User::factory()->create()->id,
            'username' => 'youtube_creator',
            'display_name' => 'YouTube Creator',
        ]);
    }

    private function youtubeItem(array $status = []): array
    {
        return [
            'id' => 'dQw4w9WgXcQ',
            'snippet' => [
                'title' => 'Sample Video',
                'channelTitle' => 'Sample Channel',
            ],
            'contentDetails' => ['duration' => 'PT3M'],
            'status' => array_merge(['privacyStatus' => 'public', 'embeddable' => true], $status),
        ];
    }
}
