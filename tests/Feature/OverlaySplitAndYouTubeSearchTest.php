<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\Donation;
use App\Models\OverlayQueue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OverlaySplitAndYouTubeSearchTest extends TestCase
{
    use RefreshDatabase;

    private Creator $creator;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'streamer_split',
            'display_name' => 'Streamer Split',
            'min_amount' => 1000,
        ]);
    }

    public function test_landing_page_has_no_simulation_or_stats_sections(): void
    {
        $response = $this->get('/')->assertOk();
        $response->assertSee('Apa itu TipPingu?');
        $response->assertSee('overlay/{token}/mediashare');
        $response->assertDontSee('id="statistik"', false);
        $response->assertDontSee('id="obs-overlay"', false);
        $response->assertDontSee('tpPhoneScroll', false);
    }

    public function test_overlay_alert_and_mediashare_routes_render_distinct_channels(): void
    {
        $token = (string) $this->creator->overlay_token;

        $this->get("/overlay/{$token}")
            ->assertOk()
            ->assertSee('const overlayChannel = "alert"', false);

        $this->get("/overlay/{$token}/mediashare")
            ->assertOk()
            ->assertSee('const overlayChannel = "mediashare"', false);
    }

    public function test_pending_overlay_endpoint_filters_by_channel(): void
    {
        $token = (string) $this->creator->overlay_token;

        $textDonation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORD-TEXT-1',
            'payment_type' => 'qris',
            'donor_name' => 'Text Donor',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'mdr_rate' => '0.007',
            'status' => 'paid',
            'media_type' => 'text',
            'message' => 'Halo streamer!',
        ]);
        OverlayQueue::create(['creator_id' => $this->creator->id, 'donation_id' => $textDonation->id, 'state' => 'queued']);

        $videoDonation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORD-YT-1',
            'payment_type' => 'qris',
            'donor_name' => 'YT Donor',
            'requested_amount' => 15000,
            'gross_amount' => 15000,
            'mdr_rate' => '0.007',
            'status' => 'paid',
            'media_type' => 'video_link',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'video_embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
            'video_provider' => 'youtube',
            'message' => 'Putar lagu ini!',
        ]);
        OverlayQueue::create(['creator_id' => $this->creator->id, 'donation_id' => $videoDonation->id, 'state' => 'queued']);

        $this->getJson("/api/overlay/{$token}/pending?channel=alert")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.media_type', 'text');

        $this->getJson("/api/overlay/{$token}/pending?channel=mediashare")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.media_type', 'video_link')
            ->assertJsonPath('data.0.media.embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0');

        // Backward compatibility when no channel parameter is provided
        $this->getJson("/api/overlay/{$token}/pending")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_youtube_search_handles_unconfigured_key_gracefully(): void
    {
        config(['services.youtube.api_key' => null]);

        $this->getJson('/api/youtube/search?q=Sheila+on+7')
            ->assertOk()
            ->assertJsonPath('configured', false)
            ->assertJsonPath('items', []);
    }

    public function test_youtube_search_returns_parsed_videos_from_api(): void
    {
        config(['services.youtube.api_key' => 'test-yt-key']);
        Http::fake([
            'www.googleapis.com/youtube/v3/search*' => Http::response([
                'items' => [
                    [
                        'id' => ['videoId' => 'dQw4w9WgXcQ'],
                        'snippet' => [
                            'title' => 'Lagu Contoh &amp; Keren',
                            'channelTitle' => 'Channel Musik',
                            'thumbnails' => [
                                'medium' => ['url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/mqdefault.jpg'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->getJson('/api/youtube/search?q=Lagu+Contoh')
            ->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.video_id', 'dQw4w9WgXcQ')
            ->assertJsonPath('items.0.title', 'Lagu Contoh & Keren')
            ->assertJsonPath('items.0.url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    }
}
