<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BlockedWord;
use App\Models\Creator;
use App\Models\User;
use App\Services\Payment\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class DonationTest extends TestCase
{
    use RefreshDatabase;

    private Creator $creator;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'demo',
            'display_name' => 'Kreator Demo',
            'min_amount' => 10000,
            'max_message_length' => 200,
            'fee_bearer' => 'creator',
        ]);
    }

    public function test_donation_creation_fee_sanitization_and_idempotency(): void
    {
        BlockedWord::create(['creator_id' => null, 'word' => 'kasar']);

        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')
            ->once() // MUST only charge once even with duplicate Idempotency-Key!
            ->andReturn([
                'transaction_id' => 'tx-sandbox-001',
                'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-sandbox-001/qr-code',
                'payment_type' => 'qris',
            ]);
        $this->app->instance(PaymentGateway::class, $gateway);

        $payload = [
            'username' => 'demo',
            'donor_name' => '<b>Budi</b>',
            'amount' => 50000,
            'message' => 'Semangatttttt jangan kasar ya',
        ];

        $first = $this->withHeaders(['Idempotency-Key' => 'idem-key-123456'])
            ->postJson('/api/donations', $payload)
            ->assertCreated();

        $second = $this->withHeaders(['Idempotency-Key' => 'idem-key-123456'])
            ->postJson('/api/donations', $payload)
            ->assertCreated();

        $this->assertSame($first->json('order_id'), $second->json('order_id'));
        $this->assertDatabaseCount('donations', 1);
        $this->assertDatabaseHas('donations', [
            'order_id' => $first->json('order_id'),
            'donor_name' => 'Budi',
            'message' => 'Semangattt jangan *** ya',
            'gross_amount' => 50000,
            'fee_amount' => 350,
            'net_amount' => 49650,
        ]);

        // Status endpoint works
        $this->getJson('/api/donations/'.$first->json('order_id'))
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('gross_amount', 50000);
    }

    public function test_donor_fee_bearer_bumps_gross_amount_so_creator_receives_requested_amount(): void
    {
        $this->creator->update(['fee_bearer' => 'donor']);
        config(['donation.mdr_rate' => '0.007']);

        $res = $this->getJson('/api/creators/demo/estimate?amount=10000')->assertOk();
        $gross = $res->json('gross_amount');
        $net = (float) $res->json('net_amount');

        $this->assertGreaterThan(10000, $gross);
        $this->assertGreaterThanOrEqual(10000.0, $net);
    }

    public function test_donation_validation_rejects_invalid_amounts(): void
    {
        $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 500, // below min 10000
        ])->assertUnprocessable();

        $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => -10000,
        ])->assertUnprocessable();

        $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 99999999, // above max
        ])->assertUnprocessable();
    }

    public function test_gateway_timeout_marks_donation_failed_and_returns_502(): void
    {
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')->once()->andThrow(new \RuntimeException('Connection timeout'));
        $this->app->instance(PaymentGateway::class, $gateway);

        $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
        ])->assertStatus(502);

        $this->assertDatabaseHas('donations', ['status' => 'failed']);
    }

    public function test_donation_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/donations', [
                'username' => 'demo',
                'donor_name' => 'Budi',
                'amount' => 100, // fails validation, still counts against throttle
            ])->assertUnprocessable();
        }

        $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 100,
        ])->assertTooManyRequests();
    }

    public function test_donate_page_renders(): void
    {
        $this->get('/u/demo')
            ->assertOk()
            ->assertSee('Dukung Kreator Demo');
    }
}
