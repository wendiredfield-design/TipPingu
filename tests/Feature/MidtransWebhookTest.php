<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\ProcessPaidDonation;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use App\Models\WebhookLog;
use App\Services\Payment\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    private Donation $donation;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'demo',
            'display_name' => 'Demo',
        ]);
        $this->donation = Donation::forceCreate([
            'creator_id' => $creator->id,
            'order_id' => '01J00000000000000000000100',
            'midtrans_transaction_id' => 'tx-100',
            'donor_name' => 'Tester',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'status' => 'pending',
        ]);
    }

    public function test_webhook_rejected_when_server_key_is_empty(): void
    {
        Queue::fake();
        config(['donation.server_key' => '']);

        $sig = hash('sha512', $this->donation->order_id.'20010000.00');
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $this->donation->order_id,
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'signature_key' => $sig,
        ])->assertForbidden();

        Queue::assertNothingPushed();
        $this->assertDatabaseHas('webhook_logs', [
            'order_id' => $this->donation->order_id,
            'signature_valid' => false,
            'http_status' => 403,
        ]);
    }

    public function test_webhook_rejects_invalid_signature_and_bad_currency(): void
    {
        Queue::fake();
        config(['donation.server_key' => 'SB-Mid-server-test-key']);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $this->donation->order_id,
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'signature_key' => str_repeat('a', 128),
        ])->assertForbidden();

        $validSig = hash('sha512', $this->donation->order_id.'20010000.00SB-Mid-server-test-key');
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $this->donation->order_id,
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'currency' => 'USD',
            'signature_key' => $validSig,
        ])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_valid_webhook_dispatches_processing_job(): void
    {
        Queue::fake();
        config(['donation.server_key' => 'SB-Mid-server-test-key']);

        $sig = hash('sha512', $this->donation->order_id.'20010000.00SB-Mid-server-test-key');
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-100',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'currency' => 'IDR',
            'signature_key' => $sig,
        ])->assertOk();

        Queue::assertPushed(ProcessPaidDonation::class, fn ($job) => $job->orderId === $this->donation->order_id);
        $this->assertDatabaseHas('webhook_logs', [
            'order_id' => $this->donation->order_id,
            'signature_valid' => true,
            'http_status' => 200,
        ]);

        // L-2: Raw signature_key must NOT be stored in webhook_logs
        $log = WebhookLog::where('order_id', $this->donation->order_id)->firstOrFail();
        $this->assertNotSame($sig, $log->payload['signature_key'] ?? null);
        $this->assertStringStartsWith('[REDACTED:sha256:', (string) ($log->payload['signature_key'] ?? ''));
    }

    public function test_valid_signature_for_unknown_order_is_ignored_safely(): void
    {
        Queue::fake();
        config(['donation.server_key' => 'SB-Mid-server-test-key']);

        $sig = hash('sha512', 'UNKNOWN-ORDER20010000.00SB-Mid-server-test-key');
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => 'UNKNOWN-ORDER',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'signature_key' => $sig,
        ])->assertOk()->assertJsonPath('message', 'Ignored');

        Queue::assertNothingPushed();
    }

    public function test_midtrans_service_verify_guards(): void
    {
        $service = new MidtransService;

        config(['donation.server_key' => null]);
        $this->assertFalse($service->verify([
            'order_id' => 'ORD1',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'signature_key' => hash('sha512', 'ORD120010000.00'),
        ]));

        config(['donation.server_key' => 'secret']);
        $this->assertFalse($service->verify([
            'order_id' => 'ORD1',
            'status_code' => 'abc',
            'gross_amount' => '10000.00',
            'signature_key' => hash('sha512', 'ORD1abc10000.00secret'),
        ]));
        $this->assertTrue($service->verify([
            'order_id' => 'ORD1',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'currency' => 'IDR',
            'signature_key' => strtoupper(hash('sha512', 'ORD120010000.00secret')),
        ]));
    }

    public function test_midtrans_environment_and_base_url_mismatch_is_rejected(): void
    {
        $service = new MidtransService;

        // Exact allowed hosts
        config(['donation.is_production' => false, 'donation.base_url' => 'https://api.sandbox.midtrans.com']);
        $service->assertEnvironmentMatchesBaseUrl();

        config(['donation.is_production' => true, 'donation.base_url' => 'https://api.midtrans.com']);
        $service->assertEnvironmentMatchesBaseUrl();

        $invalidCases = [
            // Environment / host mismatch
            [false, 'https://api.midtrans.com'],
            [true, 'https://api.sandbox.midtrans.com'],
            // Spoofed host containing "sandbox" substring (SSRF protection)
            [false, 'https://api.sandbox.midtrans.com.evil.test'],
            [false, 'https://evil-sandbox.example.com'],
            [true, 'https://api.midtrans.com.evil.test'],
            // Non-HTTPS, credentials, query, fragment, non-standard port
            [false, 'http://api.sandbox.midtrans.com'],
            [false, 'https://user:pass@api.sandbox.midtrans.com'],
            [false, 'https://api.sandbox.midtrans.com:8443'],
            [false, 'https://api.sandbox.midtrans.com?foo=bar'],
            [false, 'https://api.sandbox.midtrans.com#frag'],
            [false, 'not-a-url'],
        ];

        foreach ($invalidCases as [$isProd, $url]) {
            config(['donation.is_production' => $isProd, 'donation.base_url' => $url]);
            try {
                $service->assertEnvironmentMatchesBaseUrl();
                $this->fail("Expected RuntimeException for is_production={$isProd}, url={$url}");
            } catch (\RuntimeException) {
                $this->assertTrue(true);
            }
        }
    }
}
