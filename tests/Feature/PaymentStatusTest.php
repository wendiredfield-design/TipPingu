<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PaymentStatusTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'SB-Mid-server-test-key';

    private Creator $creator;

    private Donation $donation;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'donation.server_key' => self::KEY,
            'donation.base_url' => 'https://api.sandbox.midtrans.com',
            'donation.is_production' => false,
        ]);
        $this->creator = Creator::create([
            'user_id' => User::factory()->create()->id,
            'username' => 'demo',
            'display_name' => 'Demo',
        ]);
        $this->donation = Donation::forceCreate([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000200',
            'midtrans_transaction_id' => 'tx-200',
            'payment_type' => 'qris',
            'donor_name' => 'Tester',
            'requested_amount' => 10000,
            'gross_amount' => 10000,
            'mdr_rate' => '0.007',
            'status' => 'pending',
        ]);
    }

    private function fakeStatus(string $status): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/*/status' => Http::response([
            'status_code' => '200',
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => $status,
            'payment_type' => 'qris',
            'gross_amount' => '10000.00',
            'currency' => 'IDR',
        ])]);
    }

    private function notification(?string $signature = null): array
    {
        return [
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'payment_type' => 'qris',
            'signature_key' => $signature ?? hash('sha512', $this->donation->order_id.'20010000.00'.self::KEY),
        ];
    }

    private function assertPaidOnce(): void
    {
        $this->assertSame('paid', $this->donation->fresh()->status->value);
        $this->assertDatabaseCount('wallet_ledgers', 1);
        $this->assertDatabaseCount('overlay_queues', 1);
    }

    public function test_settlement_notification_marks_paid_and_credits_wallet_and_alert(): void
    {
        Log::spy();
        $this->fakeStatus('settlement');

        $this->postJson('/api/webhooks/midtrans', $this->notification())->assertOk();

        $this->assertPaidOnce();
        Log::shouldHaveReceived('info')->withArgs(fn (string $m, array $c = []) => $m === 'midtrans.webhook.processed' && $c['donation_status'] === 'paid');
    }

    public function test_wrong_signature_is_rejected_and_changes_nothing(): void
    {
        Log::spy();
        Http::fake();

        $this->postJson('/api/webhooks/midtrans', $this->notification(str_repeat('a', 128)))->assertForbidden();

        $this->assertSame('pending', $this->donation->fresh()->status->value);
        $this->assertDatabaseCount('wallet_ledgers', 0);
        $this->assertDatabaseCount('overlay_queues', 0);
        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')->withArgs(fn (string $m) => $m === 'midtrans.webhook.rejected');
    }

    public function test_duplicate_notification_credits_only_once(): void
    {
        $this->fakeStatus('settlement');

        $this->postJson('/api/webhooks/midtrans', $this->notification())->assertOk();
        $this->postJson('/api/webhooks/midtrans', $this->notification())->assertOk();

        $this->assertPaidOnce();
    }

    public function test_status_endpoint_confirms_payment_when_no_notification_arrived(): void
    {
        $this->fakeStatus('settlement');

        $this->getJson('/api/donations/'.$this->donation->order_id)->assertOk()->assertJsonPath('status', 'paid');
        $this->getJson('/api/donations/'.$this->donation->order_id)->assertOk();
        $this->postJson('/api/webhooks/midtrans', $this->notification())->assertOk();

        $this->assertPaidOnce();
    }

    public function test_status_endpoint_limits_midtrans_checks_while_pending(): void
    {
        $this->fakeStatus('pending');

        $this->getJson('/api/donations/'.$this->donation->order_id)->assertJsonPath('status', 'pending');
        $this->getJson('/api/donations/'.$this->donation->order_id)->assertJsonPath('status', 'pending');

        Http::assertSentCount(1);
    }

    public function test_status_endpoint_stays_available_when_cache_is_unavailable(): void
    {
        $cacheDriver = app('cache')->driver();
        Cache::shouldReceive('driver')->andReturn($cacheDriver);
        Cache::shouldReceive('add')->once()->andThrow(new \RuntimeException('Cache unavailable'));
        Log::spy();

        $this->getJson('/api/donations/'.$this->donation->order_id)
            ->assertOk()
            ->assertJsonPath('status', 'pending');

        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $message, array $context = []): bool => $message === 'donation.status_check_failed'
                && $context['order_id'] === $this->donation->order_id,
        );
    }

    public function test_expire_deny_and_cancel_are_mapped(): void
    {
        foreach (['expire' => 'expired', 'deny' => 'failed', 'cancel' => 'failed'] as $remote => $local) {
            $this->donation->forceFill(['status' => 'pending'])->save();
            Http::swap(new Factory);
            $this->fakeStatus($remote);

            $this->postJson('/api/webhooks/midtrans', $this->notification())->assertOk();

            $this->assertSame($local, $this->donation->fresh()->status->value, $remote);
        }
        $this->assertDatabaseCount('wallet_ledgers', 0);
    }

    public function test_return_address_sends_donor_to_the_status_view(): void
    {
        $this->get('/donasi/'.$this->donation->order_id.'?order_id=x&transaction_status=settlement')
            ->assertRedirect('/u/demo?order='.$this->donation->order_id);
    }

    public function test_midtrans_http_200_with_body_status_code_404_is_treated_as_not_found(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 200),
        ]);

        $status = app(\App\Services\Payment\PaymentGateway::class)->status($this->donation->order_id);

        $this->assertTrue($status['not_found'] ?? false);
        $this->assertSame('404', $status['status_code']);
        $this->assertSame('not_found', $status['transaction_status']);
    }
}
