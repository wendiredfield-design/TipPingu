<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\CreatorDonationUpdated;
use App\Events\DonationAlertDispatched;
use App\Jobs\ProcessPaidDonation;
use App\Models\Creator;
use App\Models\Donation;
use App\Models\User;
use App\Models\WalletLedger;
use App\Services\Payment\PaymentGateway;
use App\Services\Wallet\WalletService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

class WalletLedgerTest extends TestCase
{
    use RefreshDatabase;

    private Creator $creator;

    private Donation $donation;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->creator = Creator::create([
            'user_id' => $user->id,
            'username' => 'ledger_creator',
            'display_name' => 'Ledger Creator',
        ]);
        $this->donation = Donation::create([
            'creator_id' => $this->creator->id,
            'order_id' => '01J00000000000000000000200',
            'midtrans_transaction_id' => 'tx-200',
            'donor_name' => 'Dina',
            'requested_amount' => 100000,
            'gross_amount' => 100000,
            'status' => 'pending',
        ]);
    }

    public function test_job_is_unique_and_credits_ledger_only_once_on_settlement(): void
    {
        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);

        $job = new ProcessPaidDonation($this->donation->order_id);
        $this->assertInstanceOf(ShouldBeUnique::class, $job);
        $this->assertSame($this->donation->order_id, $job->uniqueId());

        $gateway = Mockery::mock(PaymentGateway::class);
        $gateway->shouldReceive('status')->twice()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);

        $wallet = app(WalletService::class);
        $job->handle($gateway, $wallet);
        // Run again to verify strict idempotency
        $job->handle($gateway, $wallet);

        $this->donation->refresh();
        $this->assertSame('paid', $this->donation->status->value);
        $this->assertSame('99300.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('wallet_ledgers', 1);
        $this->assertDatabaseCount('overlay_queues', 1);
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);

        Event::assertDispatchedTimes(DonationAlertDispatched::class, 1);
        Event::assertDispatchedTimes(CreatorDonationUpdated::class, 1);
    }

    public function test_mismatched_amount_currency_txid_or_fraud_challenge_never_credits(): void
    {
        $wallet = app(WalletService::class);
        $cases = [
            ['gross_amount' => '99999.00'],
            ['currency' => 'USD'],
            ['transaction_id' => 'tx-spoofed'],
            ['order_id' => 'DIFFERENT-ORDER'],
            ['payment_type' => 'unknown_method'],
            ['transaction_status' => 'capture', 'fraud_status' => 'challenge'],
        ];

        foreach ($cases as $override) {
            $gateway = Mockery::mock(PaymentGateway::class);
            $gateway->shouldReceive('status')->once()->andReturn(array_merge([
                'order_id' => $this->donation->order_id,
                'transaction_id' => 'tx-200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'payment_type' => 'qris',
                'currency' => 'IDR',
                'gross_amount' => '100000.00',
            ], $override));

            (new ProcessPaidDonation($this->donation->order_id))->handle($gateway, $wallet);
        }

        $this->assertDatabaseCount('wallet_ledgers', 0);
        $this->assertSame('pending', $this->donation->fresh()->status->value);
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
    }

    public function test_refund_reverses_ledger_once_and_keeps_append_only_integrity(): void
    {
        Event::fake([DonationAlertDispatched::class, CreatorDonationUpdated::class]);
        $wallet = app(WalletService::class);

        $payGateway = Mockery::mock(PaymentGateway::class);
        $payGateway->shouldReceive('status')->once()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);
        (new ProcessPaidDonation($this->donation->order_id))->handle($payGateway, $wallet);

        $refundGateway = Mockery::mock(PaymentGateway::class);
        $refundGateway->shouldReceive('status')->twice()->andReturn([
            'order_id' => $this->donation->order_id,
            'transaction_id' => 'tx-200',
            'transaction_status' => 'refund',
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => '100000.00',
        ]);

        // Run refund twice — must only reverse once!
        (new ProcessPaidDonation($this->donation->order_id))->handle($refundGateway, $wallet);
        (new ProcessPaidDonation($this->donation->order_id))->handle($refundGateway, $wallet);

        $this->assertSame('refunded', $this->donation->fresh()->status->value);
        $this->assertSame('0.00', $wallet->getBalance($this->creator));
        $this->assertDatabaseCount('wallet_ledgers', 2);
        $this->assertTrue($wallet->verifyConsistency($this->creator)['consistent']);
    }

    public function test_wallet_ledger_model_is_strictly_append_only(): void
    {
        $wallet = app(WalletService::class);
        $entry = $wallet->creditDonation($this->donation, '10000.00');

        try {
            $entry->update(['amount' => 999999]);
            $this->fail('Expected LogicException when updating ledger entry.');
        } catch (\LogicException) {
            $this->assertTrue(true);
        }

        try {
            $entry->delete();
            $this->fail('Expected LogicException when deleting ledger entry.');
        } catch (\LogicException) {
            $this->assertTrue(true);
        }

        $this->assertDatabaseHas('wallet_ledgers', ['id' => $entry->id, 'amount' => 10000]);
    }

    public function test_wallet_rejects_zero_or_negative_amounts(): void
    {
        $wallet = app(WalletService::class);

        $this->expectException(\InvalidArgumentException::class);
        $wallet->creditDonation($this->donation, '-500.00');
    }
}
