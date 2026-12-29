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
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    private Donation $donation;

    protected function setUp(): void
    {
        parent::setUp();
        config(['donation.client_key' => 'SB-Mid-client-test-key']);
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

    public function test_midtrans_charge_uses_selected_payment_method_and_returns_its_instructions(): void
    {
        config([
            'donation.server_key' => 'SB-Mid-server-test-key',
            'donation.base_url' => 'https://api.sandbox.midtrans.com',
            'donation.is_production' => false,
        ]);
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'transaction_id' => 'tx-va-001',
                'payment_type' => 'bank_transfer',
                'va_numbers' => [['bank' => 'bca', 'va_number' => '1234567890']],
            ], 201),
        ]);

        $charge = (new MidtransService)->charge('ORDER-VA-1', 10000, 'bank_bca');

        $this->assertSame('bank_transfer', $charge['payment_type']);
        $this->assertSame('1234567890', $charge['details']['va_number']);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/charge'
            && $request['payment_type'] === 'bank_transfer'
            && $request['bank_transfer']['bank'] === 'bca'
        );
    }

    public function test_gopay_charge_keeps_qr_and_deeplink_actions_separate(): void
    {
        config([
            'donation.server_key' => 'SB-Mid-server-test-key',
            'donation.base_url' => 'https://api.sandbox.midtrans.com',
            'donation.is_production' => false,
        ]);
        $qrUrl = 'https://api.sandbox.midtrans.com/v2/gopay/tx-gopay-001/qr-code';
        $deeplinkUrl = 'https://simulator.sandbox.midtrans.com/gopay/partner/app/payment-link';
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'transaction_id' => 'tx-gopay-001',
                'payment_type' => 'gopay',
                'actions' => [
                    ['name' => 'generate-qr-code', 'method' => 'GET', 'url' => $qrUrl],
                    ['name' => 'deeplink-redirect', 'method' => 'GET', 'url' => $deeplinkUrl],
                ],
            ], 201),
        ]);

        $charge = (new MidtransService)->charge('ORDER-GOPAY-1', 10000, 'gopay');

        $this->assertSame($qrUrl, $charge['qr_url']);
        $this->assertSame([
            ['name' => 'generate-qr-code', 'url' => $qrUrl],
            ['name' => 'deeplink-redirect', 'url' => $deeplinkUrl],
        ], $charge['details']['actions']);
    }

    public function test_gopay_deeplink_is_not_used_as_the_qr_url_when_qr_action_is_missing(): void
    {
        config([
            'donation.server_key' => 'SB-Mid-server-test-key',
            'donation.base_url' => 'https://api.sandbox.midtrans.com',
            'donation.is_production' => false,
        ]);
        $deeplinkUrl = 'https://simulator.sandbox.midtrans.com/gopay/partner/app/payment-link';
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'transaction_id' => 'tx-gopay-002',
                'payment_type' => 'gopay',
                'actions' => [
                    ['name' => 'deeplink-redirect', 'method' => 'GET', 'url' => $deeplinkUrl],
                ],
            ], 201),
        ]);

        $charge = (new MidtransService)->charge('ORDER-GOPAY-2', 10000, 'gopay');

        $this->assertNull($charge['qr_url']);
        $this->assertSame($deeplinkUrl, $charge['details']['actions'][0]['url']);
    }

    public function test_qris_charge_keeps_the_qr_code_action_as_its_payment_url(): void
    {
        config([
            'donation.server_key' => 'SB-Mid-server-test-key',
            'donation.base_url' => 'https://api.sandbox.midtrans.com',
            'donation.is_production' => false,
        ]);
        $qrUrl = 'https://api.sandbox.midtrans.com/v2/qris/tx-qris-001/qr-code';
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'transaction_id' => 'tx-qris-001',
                'payment_type' => 'qris',
                'actions' => [
                    ['name' => 'generate-qr-code', 'method' => 'GET', 'url' => $qrUrl],
                ],
            ], 201),
        ]);

        $charge = (new MidtransService)->charge('ORDER-QRIS-1', 10000, 'qris');

        $this->assertSame('qris', $charge['payment_type']);
        $this->assertSame($qrUrl, $charge['qr_url']);
    }

    public function test_midtrans_core_charge_maps_ewallet_card_mandiri_and_store_options(): void
    {
        config([
            'donation.server_key' => 'SB-Mid-server-test-key',
            'donation.base_url' => 'https://api.sandbox.midtrans.com',
            'donation.is_production' => false,
        ]);
        Http::fake(fn (ClientRequest $request) => Http::response([
            'transaction_id' => 'tx-'.$request['transaction_details']['order_id'],
            'payment_type' => $request['payment_type'],
        ], 201));

        $service = new MidtransService;
        $service->charge('ORDER-GOPAY-1', 10000, 'gopay');
        $service->charge('ORDER-SHOPEE-1', 10000, 'shopeepay');
        $service->charge('ORDER-CARD-1', 10000, 'credit_card', 'midtrans-card-token');
        $service->charge('ORDER-MANDIRI-1', 10000, 'bank_mandiri');
        $service->charge('ORDER-ALFA-1', 10000, 'alfamart');

        Http::assertSent(fn (ClientRequest $request): bool => $request['payment_type'] === 'gopay'
            && $request['gopay']['enable_callback'] === true
        );
        Http::assertSent(fn (ClientRequest $request): bool => $request['payment_type'] === 'shopeepay'
            && isset($request['shopeepay']['callback_url'])
        );
        Http::assertSent(fn (ClientRequest $request): bool => $request['payment_type'] === 'credit_card'
            && $request['credit_card']['token_id'] === 'midtrans-card-token'
        );
        Http::assertSent(fn (ClientRequest $request): bool => $request['payment_type'] === 'echannel'
            && isset($request['echannel']['bill_info1'])
        );
        Http::assertSent(fn (ClientRequest $request): bool => $request['payment_type'] === 'cstore'
            && $request['cstore']['store'] === 'alfamart'
        );
    }

    public function test_snap_wallet_transaction_uses_only_the_selected_official_payment_channel(): void
    {
        config([
            'donation.server_key' => 'SB-Mid-server-test-key',
            'donation.base_url' => 'https://api.sandbox.midtrans.com',
            'donation.is_production' => false,
            'donation.payment_methods.dana' => [
                'label' => 'DANA',
                'payment_type' => 'dana',
                'integration' => 'snap',
                'snap_payment_type' => 'dana',
            ],
            'donation.payment_methods.ovo' => [
                'label' => 'OVO',
                'payment_type' => 'ovo',
                'integration' => 'snap',
                'snap_payment_type' => 'ovo',
            ],
        ]);
        Http::fake(fn (ClientRequest $request) => Http::response([
            'token' => $request['enabled_payments'][0].'-snap-token',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/'.$request['enabled_payments'][0].'-token',
        ], 201));

        $service = new MidtransService;
        $dana = $service->createSnapTransaction('ORDER-DANA-1', 10000, 'dana', 'Budi');
        $ovo = $service->createSnapTransaction('ORDER-OVO-1', 10000, 'ovo', 'Rina');

        $this->assertSame('dana-snap-token', $dana['token']);
        $this->assertSame('ovo-snap-token', $ovo['token']);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $request['enabled_payments'] === ['dana']
            && $request['customer_details']['first_name'] === 'Budi'
        );
        Http::assertSent(fn (ClientRequest $request): bool => $request['enabled_payments'] === ['ovo']
            && $request['customer_details']['first_name'] === 'Rina'
        );
    }

    public function test_snap_redirect_url_is_rejected_if_it_is_not_the_current_midtrans_host(): void
    {
        config([
            'donation.server_key' => 'SB-Mid-server-test-key',
            'donation.is_production' => false,
            'donation.payment_methods.dana' => [
                'payment_type' => 'dana',
                'integration' => 'snap',
                'snap_payment_type' => 'dana',
            ],
        ]);
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'dana-snap-token',
                'redirect_url' => 'https://example.test/checkout',
            ], 201),
        ]);

        $charge = (new MidtransService)->createSnapTransaction('ORDER-DANA-2', 10000, 'dana', 'Budi');

        $this->assertSame('dana-snap-token', $charge['token']);
        $this->assertNull($charge['redirect_url']);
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
