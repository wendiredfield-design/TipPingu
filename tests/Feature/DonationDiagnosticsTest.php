<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\CreateDonation;
use App\Http\Middleware\DonationSubmissionDiagnostics;
use App\Http\Requests\StoreDonationRequest;
use App\Models\Creator;
use App\Models\User;
use App\Services\DonationDiagnostics;
use App\Services\Payment\PaymentGateway;
use App\Services\Security\TurnstileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DonationDiagnosticsTest extends TestCase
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
            if ((string) $request['response'] === 'expired-turnstile-token') {
                return Http::response(['success' => false, 'error-codes' => ['timeout-or-duplicate']], 200);
            }

            return Http::response([
                'success' => true,
                'action' => 'donate',
                'hostname' => $hostname,
            ], 200);
        });

        $user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'diagnostic_demo',
            'display_name' => 'Diagnostic Demo',
            'min_amount' => 10000,
            'max_message_length' => 200,
            'fee_bearer' => 'creator',
        ]);
    }

    public function test_mocked_turnstile_and_gateway_success_log_safe_correlated_stages(): void
    {
        Log::spy();
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')->once()->andReturn([
            'transaction_id' => 'tx-diagnostic-success',
            'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-diagnostic-success/qr-code',
            'payment_type' => 'qris',
        ]);
        $this->app->instance(PaymentGateway::class, $gateway);

        $correlationId = (string) Str::uuid();
        request()->attributes->set(DonationDiagnostics::CORRELATION_ATTRIBUTE, $correlationId);
        $diagnostics = app(DonationDiagnostics::class);
        $diagnostics->record('donation.submit.received');
        $this->assertTrue(app(TurnstileService::class)->verify('valid-turnstile-token', null, 'donate')['success']);
        $diagnostics->record('donation.validation.passed');
        $donation = app(CreateDonation::class)->handle($this->actionPayload());

        $this->assertSame('pending', $donation->status->value);
        $this->assertDiagnosticEvent('donation.submit.received', 'info', $correlationId, []);
        $this->assertDiagnosticEvent('donation.turnstile.passed', 'info', $correlationId, []);
        $this->assertDiagnosticEvent('donation.validation.passed', 'info', $correlationId, []);
        $this->assertDiagnosticEvent('donation.gateway.requested', 'info', $correlationId, [
            'operation' => 'create',
            'payment_method' => 'qris',
            'integration' => 'core',
        ]);
        $this->assertDiagnosticEvent('donation.gateway.succeeded', 'info', $correlationId, [
            'operation' => 'create',
            'payment_method' => 'qris',
            'integration' => 'core',
        ]);

        $this->assertDatabaseCount('donations', 1);
        $this->assertDatabaseCount('wallet_ledgers', 0);
        $this->assertDatabaseCount('liability_ledgers', 0);
        Http::assertSentCount(1);
    }

    public function test_invalid_turnstile_logs_safe_failure_without_creating_financial_entries(): void
    {
        Log::spy();
        $correlationId = (string) Str::uuid();
        request()->attributes->set(DonationDiagnostics::CORRELATION_ATTRIBUTE, $correlationId);
        $result = app(TurnstileService::class)->verify('expired-turnstile-token', null, 'donate');

        $this->assertFalse($result['success']);
        $this->assertSame(['timeout-or-duplicate'], $result['error_codes']);
        $this->assertDiagnosticEvent('donation.turnstile.failed', 'warning', $correlationId, [
            'category' => 'token_expired_or_used',
        ]);
        $this->assertDatabaseCount('donations', 0);
        $this->assertDatabaseCount('wallet_ledgers', 0);
        $this->assertDatabaseCount('liability_ledgers', 0);
        Http::assertSentCount(1);
    }

    public function test_invalid_form_logs_field_names_safely(): void
    {
        Log::spy();
        $correlationId = (string) Str::uuid();
        request()->attributes->set(DonationDiagnostics::CORRELATION_ATTRIBUTE, $correlationId);
        $formRequest = DiagnosticStoreDonationRequest::create('/api/donations', 'POST', [
            'username' => 'diagnostic_demo',
            'donor_name' => 'Donor',
            'amount' => 500,
        ]);
        $formRequest->headers->set('Accept', 'application/json');
        $formRequest->setContainer($this->app);
        $redirector = Mockery::mock(Redirector::class);
        $redirector->shouldReceive('getUrlGenerator')->andReturn($this->app['url']);
        $formRequest->setRedirector($redirector);
        $formRequest->setRedirectToRootForTest();

        try {
            $formRequest->validateResolved();
            $this->fail('Invalid donation form should fail validation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $this->assertDiagnosticEvent('donation.validation.failed', 'warning', $correlationId, [
            'fields' => ['amount'],
        ]);
        $this->assertDatabaseCount('donations', 0);
        Http::assertNothingSent();
    }

    public function test_gateway_failure_is_correlated_and_does_not_write_wallet_or_liability_ledgers(): void
    {
        Log::spy();
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')->once()->andThrow(new \RuntimeException('raw-provider-detail-must-not-be-logged'));
        $this->app->instance(PaymentGateway::class, $gateway);

        $correlationId = (string) Str::uuid();
        request()->attributes->set(DonationDiagnostics::CORRELATION_ATTRIBUTE, $correlationId);

        try {
            app(CreateDonation::class)->handle($this->actionPayload());
            $this->fail('Gateway failure should stop donation creation.');
        } catch (HttpException $exception) {
            $this->assertSame(502, $exception->getStatusCode());
        }

        $this->assertDiagnosticEvent('donation.gateway.failed', 'error', $correlationId, [
            'operation' => 'create',
            'category' => 'gateway_error',
            'payment_method' => 'qris',
            'integration' => 'core',
        ]);
        $this->assertDatabaseHas('donations', ['status' => 'failed']);
        $this->assertDatabaseCount('wallet_ledgers', 0);
        $this->assertDatabaseCount('liability_ledgers', 0);
        Log::shouldNotHaveReceived('error');
    }

    public function test_idempotent_replay_reuses_the_existing_payment_without_a_second_gateway_call(): void
    {
        Log::spy();
        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')->once()->andReturn([
            'transaction_id' => 'tx-diagnostic-idempotent',
            'qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-diagnostic-idempotent/qr-code',
            'payment_type' => 'qris',
        ]);
        $this->app->instance(PaymentGateway::class, $gateway);
        $action = app(CreateDonation::class);
        $firstCorrelationId = (string) Str::uuid();
        request()->attributes->set(DonationDiagnostics::CORRELATION_ATTRIBUTE, $firstCorrelationId);
        $first = $action->handle($this->actionPayload(), 'diagnostic-idem-123');

        $secondCorrelationId = (string) Str::uuid();
        request()->attributes->set(DonationDiagnostics::CORRELATION_ATTRIBUTE, $secondCorrelationId);
        $second = $action->handle($this->actionPayload(), 'diagnostic-idem-123');

        $this->assertDiagnosticEvent('donation.gateway.skipped', 'info', $secondCorrelationId, [
            'category' => 'idempotent_replay',
        ]);
        $this->assertSame($first->order_id, $second->order_id);
        $this->assertDatabaseCount('donations', 1);
        $this->assertDatabaseCount('wallet_ledgers', 0);
        $this->assertDatabaseCount('liability_ledgers', 0);
        Http::assertNothingSent();
    }

    public function test_unhandled_donation_error_reports_normally_and_logs_safe_diagnostic_event(): void
    {
        Log::spy();
        Route::post('/donations', static function () {
            throw new \RuntimeException('raw-internal-detail-must-not-be-logged');
        })->middleware(DonationSubmissionDiagnostics::class);

        $response = $this->postJson('/donations')->assertInternalServerError();
        $correlationId = $response->headers->get('X-Donation-Correlation-ID');

        $this->assertIsString($correlationId);
        $this->assertTrue(Str::isUuid($correlationId));
        $this->assertDiagnosticEvent('donation.submit.failed', 'warning', $correlationId, [
            'category' => 'internal_error',
            'status' => 500,
            'exception_class' => \RuntimeException::class,
        ]);
        Log::shouldNotHaveReceived('log', static function (string $level, string $message, array $context): bool {
            return str_contains($message, 'raw-internal-detail-must-not-be-logged')
                || str_contains(json_encode($context) ?: '', 'raw-internal-detail-must-not-be-logged');
        });
        Log::shouldHaveReceived('error')->once();
    }

    public function test_csrf_error_response_has_a_correlation_id(): void
    {
        Route::post('/donations', static function () {
            abort(419);
        })->middleware(DonationSubmissionDiagnostics::class);

        $response = $this->postJson('/donations')->assertStatus(419);

        $this->assertTrue(Str::isUuid((string) $response->headers->get('X-Donation-Correlation-ID')));
    }

    public function test_success_response_has_a_correlation_id(): void
    {
        Route::post('/donations', static function () {
            return response()->json(['ok' => true]);
        })->middleware(DonationSubmissionDiagnostics::class);

        $response = $this->postJson('/donations')->assertOk()->assertJsonPath('ok', true);

        $this->assertTrue(Str::isUuid((string) $response->headers->get('X-Donation-Correlation-ID')));
    }

    public function test_validation_error_response_has_a_correlation_id(): void
    {
        Route::post('/donations', static function () {
            abort(422);
        })->middleware(DonationSubmissionDiagnostics::class);

        $response = $this->postJson('/donations')->assertUnprocessable();

        $this->assertTrue(Str::isUuid((string) $response->headers->get('X-Donation-Correlation-ID')));
    }

    public function test_gateway_error_response_has_a_correlation_id(): void
    {
        $status = 502;
        Route::post('/donations', static function () use (&$status) {
            abort($status);
        })->middleware(DonationSubmissionDiagnostics::class);

        foreach ([502, 503] as $status) {
            $response = $this->postJson('/donations')->assertStatus($status);
            $this->assertTrue(Str::isUuid((string) $response->headers->get('X-Donation-Correlation-ID')));
        }
    }

    public function test_rate_limit_error_response_has_a_correlation_id(): void
    {
        Log::spy();
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/donations', [
                'username' => 'diagnostic_demo',
                'donor_name' => 'Donor',
                'amount' => 500,
            ])->assertUnprocessable();
        }

        $response = $this->postJson('/api/donations', [
            'username' => 'diagnostic_demo',
            'donor_name' => 'Donor',
            'amount' => 500,
        ])->assertTooManyRequests();

        $correlationId = (string) $response->headers->get('X-Donation-Correlation-ID');

        $this->assertTrue(Str::isUuid($correlationId));
        $this->assertDiagnosticEvent('donation.submit.received', 'info', $correlationId, []);
    }

    private function payload(string $turnstileToken = 'valid-turnstile-token'): array
    {
        return [
            'username' => 'diagnostic_demo',
            'donor_name' => 'Donor',
            'amount' => 10000,
            'cf-turnstile-response' => $turnstileToken,
        ];
    }

    private function actionPayload(): array
    {
        return [
            'username' => 'diagnostic_demo',
            'donor_name' => 'Donor',
            'amount' => 10000,
            'payment_method' => 'qris',
            'message' => '',
            'media_type' => 'text',
        ];
    }

    private function assertDiagnosticEvent(string $event, string $level, string $correlationId, array $context): void
    {
        Log::shouldHaveReceived('log')->withArgs(
            static function (string $actualLevel, string $actualEvent, array $actualContext) use ($event, $level, $correlationId, $context): bool {
                return $actualLevel === $level
                    && $actualEvent === $event
                    && $actualContext == ['correlation_id' => $correlationId, ...$context];
            },
        );
    }
}

class DiagnosticStoreDonationRequest extends StoreDonationRequest
{
    public function setRedirectToRootForTest(): void
    {
        $this->redirect = '/';
    }
}
