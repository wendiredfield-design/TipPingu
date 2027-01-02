<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BlockedWord;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use App\Services\Payment\PaymentGateway;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class DonationTest extends TestCase
{
    use RefreshDatabase;

    private Creator $creator;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
            'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        ]);
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);
        Http::fake(function (ClientRequest $request) use ($hostname) {
            $token = (string) $request['response'];
            if ($token === 'expired-turnstile-token') {
                return Http::response(['success' => false, 'error-codes' => ['timeout-or-duplicate']], 200);
            }

            return Http::response([
                'success' => true,
                'action' => 'donate',
                'hostname' => $token === 'valid-looking-token' ? 'attacker.example' : $hostname,
            ], 200);
        });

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

        $turnstileToken = $this->turnstileToken();
        $payload = [
            'username' => 'demo',
            'donor_name' => '<b>Budi</b>',
            'amount' => 50000,
            'message' => 'Semangatttttt jangan kasar ya',
            'cf-turnstile-response' => $turnstileToken,
        ];

        $first = $this->withHeaders(['Idempotency-Key' => 'idem-key-123456'])
            ->postJson('/api/donations', $payload)
            ->assertCreated();

        $second = $this->withHeaders(['Idempotency-Key' => 'idem-key-123456'])
            ->postJson('/api/donations', [...$payload, 'cf-turnstile-response' => $this->turnstileToken()])
            ->assertCreated();

        $this->assertSame($first->json('order_id'), $second->json('order_id'));
        $this->assertDatabaseCount('donations', 1);
        $this->assertDatabaseHas('donations', [
            'order_id' => $first->json('order_id'),
            'donor_name' => 'Budi',
            'message' => 'Semangattt jangan *** ya',
            'gross_amount' => 50000,
            'fee_amount' => 1250,
            'net_amount' => 48750,
        ]);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request): bool => $request['response'] === $turnstileToken
            && $request['secret'] === 'test-secret-key');

        // Status endpoint works and does NOT expose internal fee_amount/net_amount (L-1)
        $this->getJson('/api/donations/'.$first->json('order_id'))
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('gross_amount', 50000)
            ->assertJsonMissingPath('fee_amount')
            ->assertJsonMissingPath('net_amount');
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

    public function test_selected_virtual_account_method_is_sent_and_payment_instructions_are_saved(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')
            ->once()
            ->with(Mockery::type('string'), 10000, 'bank_bca', null)
            ->andReturn([
                'transaction_id' => 'tx-bank-001',
                'qr_url' => null,
                'payment_type' => 'bank_transfer',
                'details' => ['method' => 'bank_bca', 'bank' => 'bca', 'va_number' => '1234567890'],
            ]);
        $this->app->instance(PaymentGateway::class, $gateway);

        $response = $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
            'payment_method' => 'bank_bca',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertCreated()
            ->assertJsonPath('payment_type', 'bank_transfer')
            ->assertJsonPath('payment_details.va_number', '1234567890');

        $this->assertDatabaseHas('donations', [
            'order_id' => $response->json('order_id'),
            'payment_type' => 'bank_transfer',
        ]);
    }

    public function test_gopay_payment_response_exposes_qr_and_deeplink_for_the_payment_page(): void
    {
        $qrUrl = 'https://api.sandbox.midtrans.com/v2/gopay/tx-gopay-001/qr-code';
        $deeplinkUrl = 'https://simulator.sandbox.midtrans.com/gopay/partner/app/payment-link';
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')
            ->once()
            ->with(Mockery::type('string'), 10000, 'gopay', null)
            ->andReturn([
                'transaction_id' => 'tx-gopay-001',
                'qr_url' => $qrUrl,
                'payment_type' => 'gopay',
                'details' => [
                    'method' => 'gopay',
                    'payment_type' => 'gopay',
                    'actions' => [
                        ['name' => 'generate-qr-code', 'url' => $qrUrl],
                        ['name' => 'deeplink-redirect', 'url' => $deeplinkUrl],
                    ],
                ],
            ]);
        $this->app->instance(PaymentGateway::class, $gateway);

        $response = $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
            'payment_method' => 'gopay',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertCreated()
            ->assertJsonPath('payment_type', 'gopay')
            ->assertJsonPath('payment_url_or_qr', $qrUrl)
            ->assertJsonPath('payment_details.actions.0.name', 'generate-qr-code')
            ->assertJsonPath('payment_details.actions.1.name', 'deeplink-redirect')
            ->assertJsonPath('payment_details.actions.1.url', $deeplinkUrl);

        $this->getJson('/api/donations/'.$response->json('order_id'))
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('payment_url_or_qr', $qrUrl)
            ->assertJsonPath('payment_details.actions.1.url', $deeplinkUrl);
    }

    public function test_dana_and_ovo_snap_tokens_are_saved_as_pending_payment_instructions(): void
    {
        config([
            'donation.payment_methods.dana' => [
                'label' => 'DANA',
                'payment_type' => 'dana',
                'integration' => 'snap',
                'snap_payment_type' => 'dana',
                'expiry_seconds' => 900,
            ],
            'donation.payment_methods.ovo' => [
                'label' => 'OVO',
                'payment_type' => 'ovo',
                'integration' => 'snap',
                'snap_payment_type' => 'ovo',
                'expiry_seconds' => 65,
            ],
        ]);

        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('createSnapTransaction')
            ->twice()
            ->andReturn(
                ['token' => 'dana-snap-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/dana-token'],
                ['token' => 'ovo-snap-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/ovo-token'],
            );
        $gateway->shouldNotReceive('charge');
        $this->app->instance(PaymentGateway::class, $gateway);

        foreach (['dana', 'ovo'] as $method) {
            $response = $this->postJson('/api/donations', [
                'username' => 'demo',
                'donor_name' => 'Budi',
                'amount' => 10000,
                'payment_method' => $method,
                'cf-turnstile-response' => $this->turnstileToken(),
            ])->assertCreated()
                ->assertJsonPath('payment_type', $method)
                ->assertJsonPath('payment_details.method', $method)
                ->assertJsonPath('payment_details.payment_type', $method)
                ->assertJsonPath('payment_details.snap_token', $method.'-snap-token')
                ->assertJsonPath('status', 'pending');

            $this->getJson('/api/donations/'.$response->json('order_id'))
                ->assertOk()
                ->assertJsonPath('status', 'pending')
                ->assertJsonPath('payment_details.snap_token', $method.'-snap-token');
        }

        $this->assertDatabaseCount('donations', 2);
    }

    public function test_dana_and_ovo_are_rendered_only_when_explicitly_enabled(): void
    {
        $methods = config('donation.payment_methods');
        $methods['dana'] = [
            'label' => 'DANA',
            'payment_type' => 'dana',
            'integration' => 'snap',
            'snap_payment_type' => 'dana',
        ];
        $methods['ovo'] = [
            'label' => 'OVO',
            'payment_type' => 'ovo',
            'integration' => 'snap',
            'snap_payment_type' => 'ovo',
        ];
        config([
            'donation.client_key' => 'test-client-key',
            'donation.server_key' => 'test-server-key',
            'donation.payment_methods' => $methods,
        ]);

        $this->get('/u/demo')
            ->assertOk()
            ->assertSee('data-payment-method="dana"', false)
            ->assertSee('data-payment-method="ovo"', false)
            ->assertSee('snap.js');
    }

    public function test_unsupported_payment_method_is_rejected(): void
    {
        $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
            'cf-turnstile-response' => $this->turnstileToken(),
            'payment_method' => 'fake_bank',
        ])->assertUnprocessable();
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
            'amount' => 1000000000001, // above 1 trillion max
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
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertStatus(502);

        $this->assertDatabaseHas('donations', ['status' => 'failed']);
    }

    public function test_failed_turnstile_verification_does_not_create_a_midtrans_transaction(): void
    {
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldNotReceive('charge');
        $gateway->shouldNotReceive('createSnapTransaction');
        $this->app->instance(PaymentGateway::class, $gateway);

        $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
            'cf-turnstile-response' => 'expired-turnstile-token',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('cf-turnstile-response');

        Http::assertSent(fn ($request): bool => $request['response'] === 'expired-turnstile-token'
            && $request['secret'] === 'test-secret-key');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_turnstile_rejects_a_successful_token_for_an_unexpected_hostname(): void
    {
        $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
            'cf-turnstile-response' => 'valid-looking-token',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('cf-turnstile-response');

        $this->assertDatabaseCount('donations', 0);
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
        $methods = config('donation.payment_methods');
        unset($methods['dana'], $methods['ovo']);
        config(['donation.payment_methods' => $methods]);

        $this->get('/u/demo')
            ->assertOk()
            ->assertSee('Dukung Kreator Demo')
            ->assertSee('Pembayaran untuk')
            ->assertSee('Scan QR GoPay ini menggunakan aplikasi GoPay.')
            ->assertSee('Buka aplikasi GoPay')
            ->assertDontSee('data-payment-method="dana"')
            ->assertDontSee('data-payment-method="ovo"');
    }

    public function test_global_blocked_words_reject_duplicates_and_filter_accurately(): void
    {
        BlockedWord::create(['creator_id' => null, 'word' => 'ass']);
        BlockedWord::create(['creator_id' => $this->creator->id, 'word' => 'ass']); // Allowed: different scope_key
        BlockedWord::create(['creator_id' => null, 'word' => 'kasar']);

        // Duplicate global word (even with uppercase + zero-width char) MUST fail
        try {
            BlockedWord::create(['creator_id' => null, 'word' => "K\u{200B}ASAR"]);
            $this->fail('Expected UniqueConstraintViolationException for duplicate global blocked word.');
        } catch (UniqueConstraintViolationException) {
            $this->assertTrue(true);
        }

        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')->once()->andReturn([
            'transaction_id' => 'tx-bw-001',
            'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-bw-001/qr-code',
            'payment_type' => 'qris',
        ]);
        $this->app->instance(PaymentGateway::class, $gateway);

        $res = $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Rina',
            'amount' => 10000,
            'message' => "class pass tidak kena, tapi k\u{200B}a\u{200B}s\u{200B}a\u{200B}r dan ass disensor",
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertCreated();

        $this->assertDatabaseHas('donations', [
            'order_id' => $res->json('order_id'),
            'message' => 'class pass tidak kena, tapi *** dan *** disensor',
        ]);
    }

    public function test_mediashare_allows_small_amounts_from_100_and_rejects_removed_media_types(): void
    {
        $this->creator->update(['mediashare_rate_per_second' => 100, 'mediashare_min_amount' => 10000]);

        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')
            ->twice()
            ->andReturn(
                ['transaction_id' => 'tx-ms-100', 'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-ms-100/qr-code', 'payment_type' => 'qris'],
                ['transaction_id' => 'tx-ms-2000', 'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-ms-2000/qr-code', 'payment_type' => 'qris'],
            );
        $this->app->instance(PaymentGateway::class, $gateway);

        // Rp100 = 1 second accepted even if creator column still has legacy 10000
        $res100 = $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 100,
            'payment_method' => 'qris',
            'media_type' => 'video_link',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertCreated();
        $this->assertSame(1, Donation::where('order_id', $res100->json('order_id'))->firstOrFail()->play_duration_seconds);

        // Rp2000 = 20 seconds accepted
        $res2000 = $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Sari',
            'amount' => 2000,
            'payment_method' => 'qris',
            'media_type' => 'video_link',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertCreated();
        $this->assertSame(20, Donation::where('order_id', $res2000->json('order_id'))->firstOrFail()->play_duration_seconds);

        // < Rp100 rejected
        $this->postJson('/api/donations', [
            'username' => 'demo',
            'donor_name' => 'Budi',
            'amount' => 50,
            'payment_method' => 'qris',
            'media_type' => 'video_link',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertUnprocessable();

        // Removed media types rejected with 422
        foreach (['audio', 'image', 'video_upload', 'link'] as $removedType) {
            $this->postJson('/api/donations', [
                'username' => 'demo',
                'donor_name' => 'Budi',
                'amount' => 10000,
                'payment_method' => 'qris',
                'media_type' => $removedType,
                'cf-turnstile-response' => $this->turnstileToken(),
            ])->assertUnprocessable();
        }
    }

    public function test_donation_sensitive_fields_are_guarded_from_mass_assignment(): void
    {
        $donation = new Donation;
        $donation->fill([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000999',
            'donor_name' => 'Donor',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'status' => 'paid',
            'fee_amount' => 0,
            'net_amount' => 999999,
            'refund_amount' => 5000,
            'fraud_status' => 'accept',
            'paid_at' => now(),
            'refunded_at' => now(),
            'mdr_rate' => '0.000001',
        ]);

        $this->assertNull($donation->status);
        $this->assertNull($donation->fee_amount);
        $this->assertNull($donation->net_amount);
        $this->assertNull($donation->refund_amount);
        $this->assertNull($donation->fraud_status);
        $this->assertNull($donation->paid_at);
        $this->assertNull($donation->refunded_at);
        $this->assertNull($donation->mdr_rate);
    }
}
