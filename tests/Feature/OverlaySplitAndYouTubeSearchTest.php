<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\DonationAlertDispatched;
use App\Events\OverlayControlSkip;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\OverlayQueue;
use App\Models\User;
use App\Services\Media\VideoLinkService;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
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

    public function test_landing_page_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('TipPingu');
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

        $this->get("/overlay/{$token}/music")
            ->assertOk()
            ->assertSee('const overlayChannel = "music"', false);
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
                            'channelTitle' => 'Channel Musik - Topic',
                        ],
                    ],
                ],
            ], 200),
            'www.googleapis.com/youtube/v3/videos*' => Http::response([
                'items' => [
                    [
                        'id' => 'dQw4w9WgXcQ',
                        'snippet' => [
                            'categoryId' => '10',
                            'title' => 'Lagu Contoh &amp; Keren',
                            'channelTitle' => 'Channel Musik - Topic',
                            'thumbnails' => [
                                'medium' => ['url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/mqdefault.jpg'],
                            ],
                        ],
                        'contentDetails' => [
                            'duration' => 'PT3M33S',
                        ],
                        'topicDetails' => [
                            'topicCategories' => ['https://en.wikipedia.org/wiki/Pop_music'],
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
            ->assertJsonPath('items.0.duration_seconds', 213)
            ->assertJsonPath('items.0.duration_label', '3:33')
            ->assertJsonPath('items.0.url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');

        Http::assertSent(fn ($req): bool => str_contains($req->url(), '/youtube/v3/search')
            && str_contains($req->url(), 'topicId=%2Fm%2F04rlf')
            && str_contains($req->url(), 'videoCategoryId=10'));
    }

    public function test_video_link_service_supports_multi_platform_and_start_time(): void
    {
        $service = app(VideoLinkService::class);

        $yt = $service->parse('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=1m30s');
        $this->assertSame('youtube', $yt['provider']);
        $this->assertSame(90, $yt['start_seconds']);
        $this->assertStringContainsString('start=90', (string) $yt['embed_url']);

        $tiktok = $service->parse('https://www.tiktok.com/@creator/video/7123456789012345678', 15);
        $this->assertSame('tiktok', $tiktok['provider']);
        $this->assertSame(15, $tiktok['start_seconds']);
        $this->assertStringStartsWith('https://www.tiktok.com/player/v1/7123456789012345678', (string) $tiktok['embed_url']);

        $ig = $service->parse('https://www.instagram.com/reel/Cxyz12345/');
        $this->assertSame('instagram', $ig['provider']);
        $this->assertSame('https://www.instagram.com/reel/Cxyz12345/embed/', $ig['embed_url']);

        $vimeo = $service->parse('https://vimeo.com/12345678', 45);
        $this->assertSame('vimeo', $vimeo['provider']);
        $this->assertSame('https://player.vimeo.com/video/12345678#t=45s', $vimeo['embed_url']);

        $twitch = $service->parse('https://www.twitch.tv/videos/987654321', 120);
        $this->assertSame('twitch', $twitch['provider']);
        $this->assertStringContainsString('time=0h2m0s', (string) $twitch['embed_url']);

        $dm = $service->parse('https://www.dailymotion.com/video/x8abcde', 30);
        $this->assertSame('dailymotion', $dm['provider']);
        $this->assertSame('https://www.dailymotion.com/embed/video/x8abcde?start=30', $dm['embed_url']);

        $fb = $service->parse('https://www.facebook.com/watch/?v=1234567890');
        $this->assertSame('facebook', $fb['provider']);
        $this->assertStringStartsWith('https://www.facebook.com/plugins/video.php?href=', (string) $fb['embed_url']);

        $mp4 = $service->parse('https://cdn.example.com/clip.mp4', 12);
        $this->assertSame('direct_video', $mp4['provider']);
        $this->assertSame(12, $mp4['start_seconds']);

        $other = $service->parse('https://x.com/user/status/1234567890123456789');
        $this->assertSame('twitter', $other['provider']);
        $this->assertSame('X / Twitter', $other['label']);
    }

    public function test_music_and_mediashare_overlays_are_separated_and_broadcast_immediately(): void
    {
        $token = (string) $this->creator->overlay_token;

        $this->assertInstanceOf(
            ShouldBroadcastNow::class,
            new DonationAlertDispatched(new Donation)
        );
        $this->assertInstanceOf(
            ShouldBroadcastNow::class,
            new OverlayControlSkip($token, 'id-1')
        );

        $ms = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORD-MS-START-1',
            'payment_type' => 'qris',
            'donor_name' => 'TikTok Fan',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'mdr_rate' => '0.007',
            'status' => 'paid',
            'media_type' => 'video_link',
            'video_url' => 'https://www.tiktok.com/@creator/video/7123456789012345678',
            'video_embed_url' => 'https://www.tiktok.com/player/v1/7123456789012345678?music_info=1&description=1',
            'video_provider' => 'tiktok',
            'video_start_seconds' => 25,
        ]);
        OverlayQueue::create(['creator_id' => $this->creator->id, 'donation_id' => $ms->id, 'state' => 'queued']);

        $music = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'ORD-MUSIC-1',
            'payment_type' => 'qris',
            'donor_name' => 'Music Fan',
            'requested_amount' => 20000,
            'gross_amount' => 20000,
            'mdr_rate' => '0.007',
            'status' => 'paid',
            'media_type' => 'music',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'video_embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
            'video_provider' => 'youtube',
            'video_start_seconds' => 0,
        ]);
        OverlayQueue::create(['creator_id' => $this->creator->id, 'donation_id' => $music->id, 'state' => 'queued']);

        $this->getJson("/api/overlay/{$token}/pending?channel=mediashare")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.media_type', 'video_link')
            ->assertJsonPath('data.0.video_start_seconds', 25)
            ->assertJsonPath('data.0.media.provider', 'tiktok');

        $this->getJson("/api/overlay/{$token}/pending?channel=music")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.media_type', 'music')
            ->assertJsonPath('data.0.media.provider', 'youtube');

        $this->get("/overlay/{$token}/music")
            ->assertOk()
            ->assertSee('Now Playing • Musik YT', false)
            ->assertSee('musicProgressBar', false);

        $this->get("/overlay/{$token}/mediashare")
            ->assertOk()
            ->assertSee('TipPingu Mediashare', false)
            ->assertSee('directVideoPlayer', false);
    }

    public function test_donate_page_separates_mediashare_link_and_music_api_search_panels(): void
    {
        $html = $this->get('/u/streamer_split')->assertOk()->getContent();

        $msStart = strpos($html, 'id="panelVideoLink"');
        $musicStart = strpos($html, 'id="panelMusicSearch"');
        $vnStart = strpos($html, 'id="panelVoiceNote"');

        $this->assertNotFalse($msStart);
        $this->assertNotFalse($musicStart);
        $this->assertNotFalse($vnStart);

        $msPanel = substr($html, $msStart, $musicStart - $msStart);
        $musicPanel = substr($html, $musicStart, $vnStart - $musicStart);

        // Mediashare: link-only + duration + start time, NO YT search input
        $this->assertStringContainsString('id="videoUrlInput"', $msPanel);
        $this->assertStringContainsString('id="msDurationText"', $msPanel);
        $this->assertStringContainsString('id="videoStartMin"', $msPanel);
        $this->assertStringContainsString('id="videoStartSec"', $msPanel);
        $this->assertStringNotContainsString('id="ytSearchInput"', $msPanel);

        // Music YT: API search-only, NO paste-link input
        $this->assertStringContainsString('id="ytSearchInput"', $musicPanel);
        $this->assertStringContainsString('id="musicVideoUrlInput"', $musicPanel);
        $this->assertStringNotContainsString('id="videoUrlInput"', $musicPanel);
    }

    public function test_tiktok_short_link_resolves_safely_and_blocks_ssrf_redirects(): void
    {
        Http::fake([
            'vt.tiktok.com/ZSgood123/' => Http::response('', 302, [
                'Location' => 'https://www.tiktok.com/@creator/video/7456789012345678901',
            ]),
            'vt.tiktok.com/ZSevil123/' => Http::response('', 302, [
                'Location' => 'http://127.0.0.1:8080/internal-secret',
            ]),
        ]);

        $service = app(VideoLinkService::class);
        $resolved = $service->parse('https://vt.tiktok.com/ZSgood123/');
        $this->assertSame('tiktok', $resolved['provider']);
        $this->assertSame(
            'https://www.tiktok.com/player/v1/7456789012345678901?music_info=0&description=0&controls=1&autoplay=1&rel=0&loop=0&native_context_menu=0',
            $resolved['embed_url'],
        );
        $this->assertStringNotContainsString('muted=1', (string) $resolved['embed_url']);

        $blocked = $service->parse('https://vt.tiktok.com/ZSevil123/');
        $this->assertSame('tiktok', $blocked['provider']);
        $this->assertNull($blocked['embed_url']);
    }

    public function test_overlay_tts_endpoint_returns_cached_indonesian_audio(): void
    {
        Http::fake([
            'translate.googleapis.com/translate_tts*' => Http::response('FAKE_MP3_BYTES', 200, [
                'Content-Type' => 'audio/mpeg',
            ]),
        ]);

        $token = (string) $this->creator->overlay_token;
        $this->get('/api/overlay/invalid-token/tts?text=Halo')->assertNotFound();

        $res = $this->get("/api/overlay/{$token}/tts?text=Budi+mengirim+sepuluh+ribu+rupiah")
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/mpeg');
        $this->assertSame('FAKE_MP3_BYTES', $res->getContent());

        // Second request uses cache
        $this->get("/api/overlay/{$token}/tts?text=Budi+mengirim+sepuluh+ribu+rupiah")->assertOk();
        Http::assertSentCount(1);
    }

    public function test_creator_avatar_upload_persists_and_uses_root_relative_url(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->creator->user, ['creator:read']);

        $file = UploadedFile::fake()->image('avatar.png', 200, 200);
        $res = $this->post('/api/creator/profile/avatar', ['avatar' => $file], [
            'Accept' => 'application/json',
        ])->assertOk();

        $avatarUrl = (string) $res->json('avatar_url');
        $this->assertStringStartsWith('/storage/avatars/', $avatarUrl);

        $fresh = $this->creator->fresh();
        $this->assertNotNull($fresh->avatar_path);
        Storage::disk('public')->assertExists($fresh->avatar_path);
        $this->assertSame('/storage/'.$fresh->avatar_path, $fresh->avatar_url);
    }
}
