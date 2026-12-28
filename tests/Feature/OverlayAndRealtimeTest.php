<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $this->getJson("/api/overlay/{$token}/pending")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Siti')
            ->assertJsonPath('data.0.amount', 25000);

        $this->postJson("/api/overlay/{$token}/ack/{$this->donation->id}", ['state' => 'playing'])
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
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard Kreator');
    }
}
