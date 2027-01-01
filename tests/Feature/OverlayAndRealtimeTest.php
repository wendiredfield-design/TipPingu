<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Events\OverlayTestAlert;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\OverlayQueue;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OverlayAndRealtimeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Creator $creator;

    private Donation $donation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $this->user->id,
            'username' => 'overlay_demo',
            'display_name' => 'Overlay Demo',
        ]);
        $this->donation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000300',
            'donor_name' => 'Siti',
            'requested_amount' => 25000,
            'gross_amount' => 25000,
            'status' => 'paid',
            'message' => 'Semangat live!',
            'paid_at' => now(),
        ]);
        $this->donation->overlayQueue()->create([
            'creator_id' => $this->creator->id,
            'state' => 'queued',
        ]);
    }

    public function test_overlay_page_pending_and_ack_lifecycle(): void
    {
        $token = $this->creator->overlay_token;

        $this->get("/overlay/{$token}")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Overlay Donasi');
        $this->get('/overlay/not-a-valid-uuid')->assertNotFound();
        $overlayRoute = app('router')->getRoutes()->getByName('overlay.show');
        $this->assertNotNull($overlayRoute);
        $this->assertContains('throttle:60,1,overlay_page', $overlayRoute->gatherMiddleware());

        $this->getJson("/api/overlay/{$token}/pending")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Siti')
            ->assertJsonPath('data.0.amount', 25000);
        $this->assertSame(
            $this->donation->overlayQueue->public_id,
            $this->getJson("/api/overlay/{$token}/pending")->json('data.0.id')
        );

        $this->postJson("/api/overlay/{$token}/ack/{$this->donation->overlayQueue->public_id}", ['state' => 'playing'])
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertDatabaseHas('overlay_queues', ['donation_id' => $this->donation->id, 'state' => 'playing']);

        $this->postJson("/api/overlay/{$token}/ack/{$this->donation->id}", ['state' => 'played'])
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertDatabaseHas('overlay_queues', ['donation_id' => $this->donation->id, 'state' => 'played']);

        // Unknown / foreign donation_id returns 404
        $this->postJson("/api/overlay/{$token}/ack/999999", ['state' => 'played'])->assertNotFound();

        // Once played, pending is empty
        $this->getJson("/api/overlay/{$token}/pending")
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_overlay_rejects_invalid_token_format(): void
    {
        $this->getJson('/api/overlay/invalid-token/pending')->assertNotFound();
        $this->getJson('/api/overlay/invalid-token/health')->assertNotFound();
    }

    public function test_overlay_health_endpoint_returns_only_status(): void
    {
        $response = $this->getJson("/api/overlay/{$this->creator->overlay_token}/health")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame(['status' => 'ok'], $response->json());
    }

    public function test_overlay_polling_only_returns_paid_donations_and_reports_skips(): void
    {
        $unpaid = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000301',
            'donor_name' => 'Pending Donor',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'status' => 'pending',
        ]);
        $unpaid->overlayQueue()->create([
            'creator_id' => $this->creator->id,
            'state' => 'queued',
        ]);
        $this->donation->overlayQueue()->update(['state' => 'skipped']);

        $this->getJson("/api/overlay/{$this->creator->overlay_token}/pending")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('skipped_ids.0', $this->donation->overlayQueue->public_id);
    }

    public function test_overlay_displays_requested_amount_not_gross_payment_amount(): void
    {
        $this->donation->update([
            'requested_amount' => 10000,
            'gross_amount' => 10700,
        ]);

        $this->getJson("/api/overlay/{$this->creator->overlay_token}/pending")
            ->assertOk()
            ->assertJsonPath('data.0.amount', 10000);

        $event = new DonationAlertDispatched($this->donation->fresh());
        $this->assertSame(10000, $event->broadcastWith()['amount']);
    }

    public function test_overlay_uses_gross_amount_for_legacy_rows_without_requested_amount(): void
    {
        $this->donation->update(['requested_amount' => 0]);

        $this->getJson("/api/overlay/{$this->creator->overlay_token}/pending")
            ->assertOk()
            ->assertJsonPath('data.0.amount', 25000);
    }

    public function test_legacy_uuid_overlay_url_remains_valid_after_token_migration(): void
    {
        $legacyToken = (string) Str::uuid();
        DB::table('creators')->where('id', $this->creator->id)->update([
            'overlay_token' => (string) Str::uuid(),
            'overlay_token_hash' => hash('sha256', $legacyToken),
            'overlay_token_encrypted' => Crypt::encryptString($legacyToken),
        ]);

        $this->get("/overlay/{$legacyToken}")
            ->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer');
        $this->getJson("/api/overlay/{$legacyToken}/pending")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_public_overlay_payload_contains_only_display_data_and_public_alert_ids(): void
    {
        $response = $this->getJson("/api/overlay/{$this->creator->overlay_token}/pending")->assertOk();
        $alert = $response->json('data.0');

        $this->assertEqualsCanonicalizing(
            ['id', 'donation_id', 'name', 'amount', 'message', 'tts', 'media_type', 'play_duration', 'video_start_seconds', 'media'],
            array_keys($alert)
        );
        $this->assertSame($this->donation->overlayQueue->public_id, $alert['id']);
        $this->assertNotSame((string) $this->donation->id, $alert['id']);
        $this->assertStringNotContainsString($this->user->email, $response->getContent());
        $this->assertStringNotContainsString('payment_details', $response->getContent());
        $this->assertStringNotContainsString('overlay_token', $response->getContent());
    }

    public function test_preview_does_not_embed_the_overlay_token_or_real_donor_data(): void
    {
        $response = $this->get("/overlay/{$this->creator->overlay_token}?preview=1")
            ->assertOk()
            ->assertSee('TEST ALERT');

        $this->assertStringNotContainsString($this->creator->overlay_token, $response->getContent());
        $this->assertStringNotContainsString('Siti', $response->getContent());
        $this->assertStringNotContainsString($this->user->email, $response->getContent());
    }

    public function test_creator_can_view_and_update_only_own_overlay_settings(): void
    {
        $otherUser = User::factory()->create();
        $otherCreator = Creator::create([
            'user_id' => $otherUser->id,
            'username' => 'another_overlay',
            'display_name' => 'Another Creator Private Name',
        ]);

        Sanctum::actingAs($this->user, ['creator:overlay']);
        $settingsResponse = $this->getJson('/api/creator/overlay/settings')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('settings.position', 'center')
            ->assertJsonPath('settings.font_family', 'sans')
            ->assertJsonPath('settings.show_name', true)
            ->assertJsonMissingPath('settings.overlay_token')
            ->assertJsonMissingPath('overlay_token_hash');
        $this->assertStringNotContainsString($otherCreator->overlay_token, $settingsResponse->getContent());
        $this->assertStringNotContainsString($otherCreator->display_name, $settingsResponse->getContent());

        $settings = array_replace(Creator::DEFAULT_OVERLAY_SETTINGS, [
            'enabled' => true,
            'alert_duration' => 20,
            'minimum_amount' => 5000,
            'position' => 'bottom-right',
            'font_family' => 'serif',
            'text_size' => 32,
            'accent_color' => '#B5121B',
            'theme' => 'minimal',
            'show_name' => false,
            'show_amount' => true,
            'show_message' => false,
            'sound_enabled' => false,
            'animation' => 'fade',
            'volume' => 25,
        ]);
        $this->patchJson('/api/creator/overlay/settings', $settings)
            ->assertOk()
            ->assertJsonPath('settings.position', 'bottom-right')
            ->assertJsonPath('settings.font_family', 'serif')
            ->assertJsonPath('settings.show_name', false);

        $this->assertSame($settings, $this->creator->fresh()->overlaySettings());
        $this->get("/overlay/{$this->creator->overlay_token}")
            ->assertOk()
            ->assertSee('data-font="serif"', false);

        Sanctum::actingAs($otherUser, ['creator:overlay']);
        $otherSettings = $this->getJson('/api/creator/overlay/settings')->assertOk();
        $this->assertStringContainsString($otherCreator->overlay_token, $otherSettings->getContent());
        $this->assertStringNotContainsString($this->creator->overlay_token, $otherSettings->getContent());
    }

    public function test_overlay_settings_reject_illegal_values_without_changing_saved_settings(): void
    {
        Sanctum::actingAs($this->user, ['creator:overlay']);
        $before = $this->creator->overlaySettings();
        $invalid = array_replace($before, [
            'alert_duration' => 1000,
            'minimum_amount' => 1,
            'position' => 'javascript:alert(1)',
            'font_family' => 'url(javascript:alert(1))',
            'accent_color' => 'red; background:url(//example.invalid)',
            'theme' => 'custom',
            'volume' => 101,
        ]);

        $this->patchJson('/api/creator/overlay/settings', $invalid)->assertUnprocessable();
        $this->assertSame($before, $this->creator->fresh()->overlaySettings());
    }

    public function test_overlay_settings_patch_without_font_keeps_existing_font(): void
    {
        $settings = $this->creator->overlaySettings();
        $settings['font_family'] = 'mono';
        $this->creator->forceFill(['overlay_settings' => $settings])->save();
        unset($settings['font_family']);
        Sanctum::actingAs($this->user, ['creator:overlay']);

        $this->patchJson('/api/creator/overlay/settings', $settings)
            ->assertOk()
            ->assertJsonPath('settings.font_family', 'mono');
    }

    public function test_overlay_minimum_amount_filters_pending_alerts(): void
    {
        $settings = $this->creator->overlaySettings();
        $settings['minimum_amount'] = 30000;
        $this->creator->forceFill(['overlay_settings' => $settings])->save();

        $this->getJson("/api/overlay/{$this->creator->overlay_token}/pending")
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('settings.minimum_amount', 30000);
    }

    public function test_test_alert_is_broadcast_only_and_does_not_create_donations_or_income(): void
    {
        Event::fake([OverlayTestAlert::class, DonationAlertDispatched::class]);
        Sanctum::actingAs($this->user, ['creator:read', 'creator:overlay']);
        $donationsBefore = Donation::count();
        $ledgerCountBefore = $this->creator->walletLedgers()->count();

        $this->postJson('/api/creator/overlay/test-alert')
            ->assertAccepted()
            ->assertJsonPath('message', 'Test alert dikirim.');

        Event::assertDispatched(OverlayTestAlert::class);
        Event::assertNotDispatched(DonationAlertDispatched::class);
        $this->assertSame($donationsBefore, Donation::count());
        $this->assertSame($ledgerCountBefore, $this->creator->walletLedgers()->count());
        $this->getJson('/api/creator/donations')
            ->assertOk()
            ->assertJsonPath('summary.paid_count', 1);

        $alert = $this->getJson("/api/overlay/{$this->creator->overlay_token}/pending")
            ->assertOk()
            ->json('test_alert');
        $this->assertTrue($alert['is_test']);
        $this->assertStringStartsWith('test-', $alert['id']);
    }

    public function test_test_alert_requires_the_creator_overlay_ability_and_enabled_overlay(): void
    {
        Sanctum::actingAs($this->user, ['creator:read']);
        $this->postJson('/api/creator/overlay/test-alert')->assertForbidden();

        Sanctum::actingAs($this->user, ['creator:overlay']);
        $settings = $this->creator->overlaySettings();
        $settings['enabled'] = false;
        $this->creator->forceFill(['overlay_settings' => $settings])->save();
        $this->postJson('/api/creator/overlay/test-alert')->assertStatus(409);
    }

    public function test_creator_cannot_ack_other_creators_donation_overlay(): void
    {
        $otherUser = User::factory()->create();
        $otherCreator = Creator::create([
            'user_id' => $otherUser->id,
            'username' => 'other_overlay_creator',
            'display_name' => 'Other Overlay Creator',
        ]);

        // Other creator tries to ack $this->donation (belongs to $this->creator) using own overlay token
        $res = $this->postJson("/api/overlay/{$otherCreator->overlay_token}/ack/{$this->donation->id}", [
            'state' => 'played',
        ]);

        $res->assertNotFound()
            ->assertJsonMissingPath('donor_name')
            ->assertJsonMissingPath('amount')
            ->assertJsonMissingPath('overlay_token');

        $content = (string) $res->getContent();
        $this->assertStringNotContainsString('Siti', $content);
        $this->assertStringNotContainsString('Semangat live!', $content);
        $this->assertStringNotContainsString($this->creator->overlay_token, $content);

        // Original creator's overlay queue MUST remain untouched
        $this->assertDatabaseHas('overlay_queues', [
            'donation_id' => $this->donation->id,
            'creator_id' => $this->creator->id,
            'state' => 'queued',
        ]);
    }

    public function test_broadcast_events_use_expected_channels_and_payloads(): void
    {
        $alert = new DonationAlertDispatched($this->donation);
        $this->assertSame('overlay.'.$this->creator->overlay_token, $alert->broadcastOn()->name);
        $this->assertSame('alert', $alert->broadcastAs());
        $this->assertSame('Siti', $alert->broadcastWith()['name']);

        $privateEvent = new CreatorDonationUpdated($this->donation);
        $this->assertInstanceOf(PrivateChannel::class, $privateEvent->broadcastOn());
        $this->assertSame('private-creator.'.$this->creator->id, $privateEvent->broadcastOn()->name);
        $this->assertSame('donation.updated', $privateEvent->broadcastAs());
    }

    public function test_private_creator_channel_authorization_callback(): void
    {
        $otherUser = User::factory()->create();
        Creator::create([
            'user_id' => $otherUser->id,
            'username' => 'other_creator',
            'display_name' => 'Other',
        ]);

        // Load channels.php and verify callback directly
        $channels = require base_path('routes/channels.php');
        $broadcaster = app(Factory::class)->connection();

        $auth = $broadcaster->getChannels();
        $callback = $auth['creator.{creatorId}'] ?? null;
        $this->assertNotNull($callback);

        $this->assertTrue($callback($this->user, (string) $this->creator->id));
        $this->assertFalse($callback($otherUser, (string) $this->creator->id));
    }

    public function test_dashboard_page_renders(): void
    {
        $response = $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Kreator')
            ->assertSee('URL Overlay Browser Source')
            ->assertSee('Pengaturan Tampilan')
            ->assertSee('id="overlayFont"', false)
            ->assertSee('Pratinjau Overlay')
            ->assertSee('Kirim Test Alert')
            ->assertDontSee('URL Overlay OBS / TikTok LIVE');

        $this->assertMatchesRegularExpression(
            '/<aside(?=[^>]*id="sk-mobile-drawer")(?=[^>]*aria-hidden="true")(?=[^>]*\binert(?:\s|>))[^>]*>/s',
            $response->getContent()
        );
    }

    public function test_streaming_guide_discloses_per_app_compatibility_limits(): void
    {
        $this->get('/panduan-overlay')
            ->assertOk()
            ->assertSee('OBS Studio')
            ->assertSee('Streamlabs Desktop')
            ->assertSee('XSplit Broadcaster')
            ->assertSee('TikTok LIVE Studio')
            ->assertSee('PRISM Live Studio')
            ->assertSee('vMix')
            ->assertSee('belum diuji')
            ->assertSee('https://www.tiktok.com/live/studio/help/article/Get-started-with-your-first-LIVE/Whats-a-source');
    }

    public function test_global_playback_lock_prevents_concurrent_mediashare_and_music_playback(): void
    {
        $token = (string) $this->creator->overlay_token;

        $msDonation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'LOCK-MS-1',
            'payment_type' => 'qris',
            'donor_name' => 'Media Fan',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'mdr_rate' => '0.007',
            'status' => 'paid',
            'media_type' => 'video_link',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'video_embed_url' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0',
            'video_provider' => 'youtube',
            'play_duration_seconds' => 30,
        ]);
        $msQueue = OverlayQueue::create([
            'creator_id' => $this->creator->id,
            'donation_id' => $msDonation->id,
            'state' => 'queued',
        ]);

        $musicDonation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => 'LOCK-MUSIC-1',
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
            'play_duration_seconds' => 180,
        ]);
        $musicQueue = OverlayQueue::create([
            'creator_id' => $this->creator->id,
            'donation_id' => $musicDonation->id,
            'state' => 'queued',
        ]);

        // Start mediashare playback -> acquires global lock
        $this->postJson("/api/overlay/{$token}/ack/{$msQueue->public_id}", ['state' => 'playing'])
            ->assertOk();

        // Mediashare polling still sees its own active item
        $this->getJson("/api/overlay/{$token}/pending?channel=mediashare")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $msQueue->public_id);

        // Music polling MUST wait (returns empty) while mediashare holds the lock
        $this->getJson("/api/overlay/{$token}/pending?channel=music")
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Releasing via dashboard skip clears the lock immediately
        Sanctum::actingAs($this->user, ['creator:overlay', 'creator:read']);
        $this->postJson('/dashboard/overlay/control', ['action' => 'skip'])
            ->assertOk();

        // Now music channel can immediately pick up its queued item
        $this->getJson("/api/overlay/{$token}/pending?channel=music")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $musicQueue->public_id);

        // Lock acquired for music, released via ack('played')
        $this->postJson("/api/overlay/{$token}/ack/{$musicQueue->public_id}", ['state' => 'playing'])
            ->assertOk();
        $this->postJson("/api/overlay/{$token}/ack/{$musicQueue->public_id}", ['state' => 'played'])
            ->assertOk();

        $this->assertNull(Cache::get("overlay_active_lock_{$this->creator->id}"));
    }
}
