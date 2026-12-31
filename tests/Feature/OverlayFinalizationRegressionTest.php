<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\DonationAlertDispatched;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OverlayFinalizationRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Creator $creator;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'overlay_final',
            'display_name' => 'Overlay Final',
            'fee_bearer' => 'donor',
        ]);
    }

    public function test_overlay_alert_uses_requested_amount_and_public_queue_id_with_donor_fee(): void
    {
        $donation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000900',
            'donor_name' => 'Dewi',
            'requested_amount' => 10000,
            'gross_amount' => 10700,
            'fee_amount' => 700,
            'net_amount' => 10000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $queue = $donation->overlayQueue()->create([
            'creator_id' => $this->creator->id,
            'state' => 'queued',
        ]);

        $payload = (new DonationAlertDispatched($donation->fresh()))->broadcastWith();
        $this->assertSame(10000, $payload['amount']);
        $this->assertSame($queue->public_id, $payload['id']);
        $this->assertNotSame((string) $donation->id, (string) $payload['id']);

        $pending = $this->getJson('/api/overlay/'.$this->creator->overlay_token.'/pending')->assertOk();
        $pending->assertJsonPath('data.0.amount', 10000)
            ->assertJsonPath('data.0.id', $queue->public_id);
    }

    public function test_overlay_view_keeps_transparent_stage_reverb_polling_reconnect_and_deduplication(): void
    {
        $view = (string) file_get_contents(resource_path('views/overlay.blade.php'));
        foreach ([
            'background: transparent !important',
            'pointer-events: none',
            'const done = new Map()',
            'scheduleFastPoll',
            '2500',
            'state_change',
            'conn.connect?.()',
            'window.Echo',
            'channel(`overlay.${token}`)',
            'listen(\'.alert\'',
            'TEST ALERT',
            'is_test',
            'ack(alert.id, \'playing\')',
            'ack(alert.id, \'played\')',
            'alert.timers',
        ] as $contract) {
            $this->assertStringContainsString($contract, $view, "Missing overlay contract: {$contract}");
        }
    }

    public function test_preview_alert_is_synthetic_and_never_exposes_real_token_or_donor(): void
    {
        $donation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000901',
            'donor_name' => 'Rahasia Donatur',
            'requested_amount' => 50000,
            'gross_amount' => 50000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $donation->overlayQueue()->create(['creator_id' => $this->creator->id, 'state' => 'queued']);

        $response = $this->get('/overlay/'.$this->creator->overlay_token.'?preview=1')->assertOk();
        $response->assertSee('Donatur Contoh')
            ->assertSee('TEST ALERT')
            ->assertDontSee('Rahasia Donatur')
            ->assertDontSee($this->creator->overlay_token);
    }
}
