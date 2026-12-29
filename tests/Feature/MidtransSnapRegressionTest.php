<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use App\Services\Payment\MidtransService;
use App\Services\Payment\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class MidtransSnapRegressionTest extends TestCase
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
            'donation.server_key' => 'SB-Mid-server-test-key',
            'donation.client_key' => 'SB-Mid-client-test-key',
            'donation.base_url' => 'https://api.sandbox.midtrans.com',
            'donation.is_production' => false,
        ]);
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => true], 200),
        ]);

        $user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'snap_demo',
            'display_name' => 'Snap Demo',
        ]);
    }

    /** @var array<string, string|false> */
    private array $originalEnv = [];

    protected function tearDown(): void
    {
        foreach ($this->originalEnv as $key => $value) {
            if ($value === false) {
                putenv($key);
                unset($_ENV[$key]);
            } else {
                putenv($key.'='.$value);
                $_ENV[$key] = $value;
            }
        }
        $this->originalEnv = [];
        parent::tearDown();
    }

    private function withDonationEnv(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, $this->originalEnv)) {
                $existing = getenv($key);
                $this->originalEnv[$key] = $existing === false ? false : (string) $existing;
            }
            putenv($key.'='.$value);
            $_ENV[$key] = $value;
        }
        config(['donation' => require config_path('donation.php')]);
    }

    private function enableSnapChannels(): void
    {
        $methods = config('donation.payment_methods');
        $methods['dana'] = [
            'label' => 'DANA',
            'payment_type' => 'dana',
            'group' => 'E-Wallet',
            'integration' => 'snap',
            'snap_payment_type' => 'dana',
            'expiry_seconds' => 900,
        ];
        $methods['ovo'] = [
            'label' => 'OVO',
            'payment_type' => 'ovo',
            'group' => 'E-Wallet',
            'integration' => 'snap',
            'snap_payment_type' => 'ovo',
            'expiry_seconds' => 65,
        ];
        config(['donation.payment_methods' => $methods]);
    }

    public function test_snap_js_is_loaded_only_for_snap_channels_and_matches_the_environment(): void
    {
        $this->enableSnapChannels();

        $sandbox = $this->get('/u/snap_demo')->assertOk();
        $sandbox->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false)
            ->assertSee('data-client-key="SB-Mid-client-test-key"', false)
            ->assertSee('snap.pay(', false)
            ->assertDontSee('https://app.midtrans.com/snap/snap.js', false)
            ->assertDontSee('SB-Mid-server-test-key');

        config([
            'donation.is_production' => true,
            'donation.base_url' => 'https://api.midtrans.com',
        ]);
        $this->get('/u/snap_demo')->assertOk()
            ->assertSee('https://app.midtrans.com/snap/snap.js', false)
            ->assertDontSee('https://app.sandbox.midtrans.com/snap/snap.js', false)
            ->assertDontSee('SB-Mid-server-test-key');

        config(['donation.payment_methods' => array_diff_key(
            config('donation.payment_methods'),
            ['dana' => true, 'ovo' => true],
        )]);
        $this->get('/u/snap_demo')->assertOk()
            ->assertDontSee('snap/snap.js', false)
            ->assertSee('MIDTRANS_CLIENT_KEY')
            ->assertSee('MIDTRANS_SERVER_KEY');
    }

    public function test_dana_and_ovo_require_explicit_flags_and_both_midtrans_keys(): void
    {
        $this->withDonationEnv([
            'MIDTRANS_SERVER_KEY' => 'SB-Mid-server-test-key',
            'MIDTRANS_CLIENT_KEY' => 'SB-Mid-client-test-key',
            'MIDTRANS_DANA_ENABLED' => 'false',
            'MIDTRANS_OVO_ENABLED' => 'false',
        ]);
        $this->get('/u/snap_demo')->assertOk()
            ->assertDontSee('data-payment-method="dana"', false)
            ->assertDontSee('data-payment-method="ovo"', false)
            ->assertSee('DANA dan OVO menggunakan Midtrans Snap');

        $this->withDonationEnv([
            'MIDTRANS_SERVER_KEY' => 'SB-Mid-server-test-key',
            'MIDTRANS_CLIENT_KEY' => '',
            'MIDTRANS_DANA_ENABLED' => 'true',
            'MIDTRANS_OVO_ENABLED' => 'true',
        ]);
        $this->get('/u/snap_demo')->assertOk()
            ->assertDontSee('data-payment-method="dana"', false)
            ->assertDontSee('data-payment-method="ovo"', false);

        $this->withDonationEnv([
            'MIDTRANS_SERVER_KEY' => '',
            'MIDTRANS_CLIENT_KEY' => 'SB-Mid-client-test-key',
            'MIDTRANS_DANA_ENABLED' => 'true',
            'MIDTRANS_OVO_ENABLED' => 'true',
        ]);
        $this->get('/u/snap_demo')->assertOk()
            ->assertDontSee('data-payment-method="dana"', false)
            ->assertDontSee('data-payment-method="ovo"', false);

        $this->withDonationEnv([
            'MIDTRANS_SERVER_KEY' => 'SB-Mid-server-test-key',
            'MIDTRANS_CLIENT_KEY' => 'SB-Mid-client-test-key',
            'MIDTRANS_DANA_ENABLED' => 'true',
            'MIDTRANS_OVO_ENABLED' => 'true',
        ]);
        $this->get('/u/snap_demo')->assertOk()
            ->assertSee('data-payment-method="dana"', false)
            ->assertSee('data-payment-method="ovo"', false)
            ->assertDontSee('/api/dana', false)
            ->assertDontSee('/api/ovo', false);
    }

    public function test_snap_transaction_uses_official_channel_and_rejects_invalid_environment_or_token(): void
    {
        $this->enableSnapChannels();
        $service = new MidtransService;

        $snapResponse = [
            'token' => 'valid-snap-token-1234',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/valid-snap-token-1234',
        ];
        Http::fake(function () use (&$snapResponse) {
            return Http::response($snapResponse, 201);
        });

        $result = $service->createSnapTransaction('ORDER-SNAP-1', 10000, 'dana', 'Budi');
        $this->assertSame('valid-snap-token-1234', $result['token']);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $request['enabled_payments'] === ['dana']
            && $request['transaction_details'] === ['order_id' => 'ORDER-SNAP-1', 'gross_amount' => 10000]
            && $request['callbacks']['finish'] === url('/donasi/ORDER-SNAP-1')
            && $request['customer_details']['first_name'] === 'Budi'
            && $request->hasHeader('Authorization'));

        config(['donation.is_production' => true]);
        try {
            $service->createSnapTransaction('ORDER-SNAP-2', 10000, 'ovo', 'Budi');
            $this->fail('Environment mismatch must be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('URL Midtrans sandbox', $e->getMessage());
        }
        config(['donation.is_production' => false]);

        config(['donation.client_key' => null]);
        try {
            $service->createSnapTransaction('ORDER-SNAP-3', 10000, 'ovo', 'Budi');
            $this->fail('Missing client key must be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('MIDTRANS_CLIENT_KEY', $e->getMessage());
        }
        config(['donation.client_key' => 'SB-Mid-client-test-key']);

        $methods = config('donation.payment_methods');
        $methods['ovo']['snap_payment_type'] = 'fake_ovo_channel';
        config(['donation.payment_methods' => $methods]);
        try {
            $service->createSnapTransaction('ORDER-SNAP-4', 10000, 'ovo', 'Budi');
            $this->fail('Unofficial Snap channel must be rejected.');
        } catch (\InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $this->enableSnapChannels();
        $snapResponse = ['token' => 'x'];
        try {
            $service->createSnapTransaction('ORDER-SNAP-5', 10000, 'ovo', 'Budi');
            $this->fail('Invalid Snap token must be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('token pembayaran Snap', $e->getMessage());
        }
    }

    public function test_idempotency_retry_after_gateway_failure_does_not_return_a_failed_order(): void
    {
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')
            ->once()
            ->andThrow(new \RuntimeException('Gateway timeout'));
        $gateway->shouldReceive('charge')
            ->once()
            ->andReturn([
                'transaction_id' => 'tx-retry-1',
                'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-retry-1/qr-code',
                'payment_type' => 'qris',
            ]);
        $this->app->instance(PaymentGateway::class, $gateway);

        $payload = [
            'username' => 'snap_demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
            'cf-turnstile-response' => $this->turnstileToken(),
        ];
        $headers = ['Idempotency-Key' => 'idem-retry-123456'];

        $this->withHeaders($headers)->postJson('/api/donations', $payload)->assertStatus(502);
        $this->assertSame(1, Donation::where('status', 'failed')->count());

        $retried = $this->withHeaders($headers)->postJson('/api/donations', [
            ...$payload,
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertCreated();
        $this->assertSame('pending', $retried->json('status'));

        $same = $this->withHeaders($headers)->postJson('/api/donations', [
            ...$payload,
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertCreated();
        $this->assertSame($retried->json('order_id'), $same->json('order_id'));
        $this->assertSame(2, Donation::count());
    }

    public function test_return_from_payment_page_is_not_proof_of_payment(): void
    {
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => true], 200),
            'api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404),
        ]);
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')->once()->andReturn([
            'transaction_id' => 'tx-return-1',
            'qr_url' => null,
            'payment_type' => 'qris',
        ]);
        $this->app->instance(PaymentGateway::class, $gateway);

        $created = $this->postJson('/api/donations', [
            'username' => 'snap_demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
            'cf-turnstile-response' => $this->turnstileToken(),
        ])->assertCreated();
        $orderId = $created->json('order_id');

        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);
        $this->get('/u/snap_demo?order='.$orderId)->assertOk()
            ->assertSee('Menunggu konfirmasi');
        $this->getJson('/api/donations/'.$orderId)->assertOk()
            ->assertJsonPath('status', 'pending');
        Event::assertNotDispatched(DonationAlertDispatched::class);
    }

    public function test_donate_view_guards_snap_environment_repeated_clicks_and_error_states(): void
    {
        $view = (string) file_get_contents(resource_path('views/donate.blade.php'));
        foreach ([
            'expectedSnapHost',
            'snapClientReady',
            'snapPayInProgress',
            'window.snap.pay(',
            'onSuccess',
            'onPending',
            'onError',
            'onClose',
            'refreshStatusOnce',
            'Idempotency-Key',
            'snap-unavailable',
            'checkout-created',
            'checkout-failed',
            'captcha-failed',
            'connection-error',
            'status-info',
            'status-paid',
            'status-expired',
            'status-failed',
            'status-cancel',
        ] as $contract) {
            $this->assertStringContainsString($contract, $view, "Missing donate view contract: {$contract}");
        }
    }
}
