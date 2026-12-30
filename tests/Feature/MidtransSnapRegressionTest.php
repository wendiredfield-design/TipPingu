<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\CreateDonation;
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
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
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
        $hostname = parse_url((string) config('app.url'), PHP_URL_HOST);
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response([
                'success' => true,
                'action' => 'donate',
                'hostname' => $hostname,
            ], 200),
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

    /** @var array<string, string|false> */
    private array $originalServer = [];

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
        foreach ($this->originalServer as $key => $value) {
            if ($value === false) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $value;
            }
        }
        $this->originalEnv = [];
        $this->originalServer = [];
        parent::tearDown();
    }

    private function withDonationEnv(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, $this->originalEnv)) {
                $existing = getenv($key);
                $this->originalEnv[$key] = $existing === false ? false : (string) $existing;
                $serverValue = $_SERVER[$key] ?? false;
                $this->originalServer[$key] = $serverValue === false ? false : (string) $serverValue;
            }
            putenv($key.'='.$value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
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

    public function test_midtrans_status_returns_not_found_only_for_http_404(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/ORDER-404/status' => Http::response([], 404),
        ]);

        $status = app(MidtransService::class)->status('ORDER-404');

        $this->assertSame([
            'status_code' => '404',
            'transaction_status' => 'not_found',
            'not_found' => true,
        ], $status);
    }

    public function test_idempotency_retry_reconciles_gateway_timeout_and_reuses_the_same_order(): void
    {
        $orderId = null;
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')
            ->once()
            ->andThrow(new \RuntimeException('Gateway timeout'));
        $gateway->shouldReceive('status')
            ->once()
            ->with(Mockery::type('string'))
            ->andReturn(['status_code' => '404', 'transaction_status' => 'not_found', 'not_found' => true]);
        $gateway->shouldReceive('charge')
            ->once()
            ->withArgs(function (string $retryOrderId, int $amount, string $method, ?string $cardToken) use (&$orderId): bool {
                return $retryOrderId === $orderId && $amount === 10000 && $method === 'qris' && $cardToken === null;
            })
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
        $idempotencyKey = 'idem-retry-123456';
        $this->assertActionException(502, fn () => app(CreateDonation::class)->handle($payload, $idempotencyKey));
        $this->assertSame(1, Donation::where('status', 'failed')->count());
        $orderId = Donation::firstOrFail()->order_id;

        $retried = app(CreateDonation::class)->handle($payload, $idempotencyKey);
        $this->assertSame('pending', $retried->status->value);
        $this->assertSame($orderId, $retried->order_id);

        $same = app(CreateDonation::class)->handle($payload, $idempotencyKey);
        $this->assertSame($retried->order_id, $same->order_id);
        $this->assertSame(1, Donation::count());
    }

    public function test_retry_does_not_charge_when_gateway_status_cannot_be_reconciled(): void
    {
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')
            ->once()
            ->andThrow(new \RuntimeException('Gateway timeout'));
        $gateway->shouldReceive('status')
            ->once()
            ->andThrow(new \RuntimeException('Status API unavailable'));
        $this->app->instance(PaymentGateway::class, $gateway);

        $payload = [
            'username' => 'snap_demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
            'cf-turnstile-response' => $this->turnstileToken(),
        ];
        $idempotencyKey = 'idem-status-error-123';
        $this->assertActionException(502, fn () => app(CreateDonation::class)->handle($payload, $idempotencyKey));
        $this->assertActionException(503, fn () => app(CreateDonation::class)->handle($payload, $idempotencyKey));
        $this->assertSame(1, Donation::count());
        $this->assertSame(1, Donation::where('status', 'failed')->count());
    }

    public function test_retry_does_not_charge_when_midtrans_reports_an_existing_transaction(): void
    {
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')
            ->once()
            ->andThrow(new \RuntimeException('Gateway timeout'));
        $gateway->shouldReceive('status')
            ->once()
            ->andReturn(['status_code' => '200', 'transaction_status' => 'pending']);
        $this->app->instance(PaymentGateway::class, $gateway);

        $payload = [
            'username' => 'snap_demo',
            'donor_name' => 'Budi',
            'amount' => 10000,
            'cf-turnstile-response' => $this->turnstileToken(),
        ];
        $idempotencyKey = 'idem-status-pending-123';
        $this->assertActionException(502, fn () => app(CreateDonation::class)->handle($payload, $idempotencyKey));
        $orderId = Donation::firstOrFail()->order_id;
        $exception = $this->assertActionException(409, fn () => app(CreateDonation::class)->handle($payload, $idempotencyKey));
        $this->assertStringContainsString($orderId, $exception->getMessage());
        $this->assertSame(1, Donation::count());
        $this->assertSame(1, Donation::where('status', 'failed')->count());
    }

    private function assertActionException(int $status, callable $attempt): HttpExceptionInterface
    {
        try {
            $attempt();
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame($status, $exception->getStatusCode());

            return $exception;
        }

        $this->fail("Expected the donation action to fail with HTTP {$status}.");
    }

    public function test_return_from_payment_page_is_not_proof_of_payment(): void
    {
        Http::fake([
            'challenges.cloudflare.com/*' => Http::response([
                'success' => true,
                'action' => 'donate',
                'hostname' => parse_url((string) config('app.url'), PHP_URL_HOST),
            ], 200),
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
            'donation-idempotency:',
            'sessionStorage.setItem(idempotencyStorageKey, idempotencyKey)',
            'snap-unavailable',
            'checkout-created',
            'checkout-failed',
            'captcha-failed',
            'connection-error',
            'https://api.midtrans.com/v2/assets/js/midtrans-new-3ds.min.js',
            'data-environment="{{ config(\'donation.is_production\') ? \'production\' : \'sandbox\' }}"',
            'onSuccess: (response) =>',
            'onFailure: (response) =>',
            'status-info',
            'status-paid',
            'status-expired',
            'status-failed',
            'status-cancel',
        ] as $contract) {
            $this->assertStringContainsString($contract, $view, "Missing donate view contract: {$contract}");
        }

        $this->assertStringNotContainsString('/v2/assets/js/midtrans.js', $view);

        $submitScript = substr($view, (int) strpos($view, "donateForm.addEventListener('submit'"));
        $this->assertLessThan(
            strpos($submitScript, 'const cardToken = await tokenizeCard();'),
            strpos($submitScript, 'const turnstileToken = turnstileWidgetId'),
        );
        $this->assertStringNotContainsString('idempotencyKey = null;', $submitScript);
    }
}
